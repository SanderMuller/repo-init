#!/usr/bin/env node
// Reads the events that the local Sentry receiver (`composer sentry`) holds for
// this checkout. Every checkout sends to the same receiver; config/sentry.php sets `server_name`
// to the checkout folder name, and this script keeps only those events.
//
//   node tools/verify/sentry-events.mjs                 # one summary line per event
//   node tools/verify/sentry-events.mjs --id <eventId>  # the event as JSON: app frames and the throwing frame, no `modules` list
//   node tools/verify/sentry-events.mjs --id <eventId> --full-stack  # every stack frame, vendor frames included
//   node tools/verify/sentry-events.mjs --id <eventId> --modules     # keep `modules` (every Composer package)
//   node tools/verify/sentry-events.mjs --all           # events of every checkout
//   node tools/verify/sentry-events.mjs --since 5m      # only events of the last 5 minutes
//   node tools/verify/sentry-events.mjs --peer <name>   # only events of one agent (AGENT_PEER, else CLAUDE_CODE_SESSION_ID, or X-Agent-Peer)
//   node tools/verify/sentry-events.mjs --workspace <folder>  # events of another checkout
//   node tools/verify/sentry-events.mjs --wait 5000     # read the stream for 5 s (default 2000 ms)
//
// The receiver URL comes from --url, else SENTRY_SPOTLIGHT_URL from the environment, else
// SENTRY_SPOTLIGHT_URL from .env, else http://localhost:8979 (the config/sentry.php default).
import {readFileSync} from 'node:fs';
import {basename, dirname, resolve} from 'node:path';
import {fileURLToPath} from 'node:url';
import {parseArgs} from 'node:util';

const PROJECT_ROOT = resolve(dirname(fileURLToPath(import.meta.url)), '..', '..');
const DEFAULT_URL = 'http://localhost:8979';

const {values: args} = parseArgs({
    options: {
        all: {type: 'boolean', default: false},
        'full-stack': {type: 'boolean', default: false},
        id: {type: 'string'},
        modules: {type: 'boolean', default: false},
        peer: {type: 'string'},
        since: {type: 'string'},
        url: {type: 'string'},
        wait: {type: 'string', default: '2000'},
        workspace: {type: 'string', default: basename(PROJECT_ROOT)},
    },
});

function envFileValue(key) {
    let raw;

    try {
        raw = readFileSync(resolve(PROJECT_ROOT, '.env'), 'utf8');
    } catch {
        return undefined;
    }

    for (const line of raw.split('\n')) {
        const match = line.match(/^\s*(?:export\s+)?([A-Z0-9_]+)\s*=\s*(.*)\s*$/);

        if (match && match[1] === key) {
            return match[2].trim().replace(/^(['"])(.*)\1$/, '$2');
        }
    }

    return undefined;
}

function receiverUrl() {
    const configured = args.url || process.env.SENTRY_SPOTLIGHT_URL || envFileValue('SENTRY_SPOTLIGHT_URL') || DEFAULT_URL;

    return configured.replace(/\/stream$/, '').replace(/\/$/, '');
}

function sinceTimestamp() {
    if (! args.since) {
        return 0;
    }

    const match = args.since.match(/^(\d+)([smh])$/);

    if (! match) {
        throw new Error(`--since takes a number and s, m or h, for example 5m; got "${args.since}"`);
    }

    const seconds = Number(match[1]) * {s: 1, m: 60, h: 3600}[match[2]];

    return Date.now() / 1000 - seconds;
}

// The receiver replays the envelopes it holds, then keeps the stream open; the `--wait` abort is the normal end.
async function readEnvelopes(url) {
    const controller = new AbortController();
    const timer = setTimeout(() => controller.abort(), Number(args.wait));
    let body = '';

    try {
        const response = await fetch(`${url}/stream`, {
            headers: {Accept: 'text/event-stream'},
            signal: controller.signal,
        });

        if (! response.ok) {
            throw new Error(`HTTP ${response.status}`);
        }

        const decoder = new TextDecoder();

        for await (const chunk of response.body) {
            body += decoder.decode(chunk, {stream: true});
        }
    } catch (error) {
        if (error.name !== 'AbortError') {
            throw new Error(`cannot read the local Sentry receiver at ${url}/stream (${error.message}). Is the receiver running? Start it with \`composer sentry\`.`, {cause: error});
        }
    } finally {
        clearTimeout(timer);
    }

    return body
        .split('\n\n')
        .map((block) => block.split('\n').filter((line) => line.startsWith('data:')).map((line) => line.slice(5).trim()).join(''))
        .flatMap((data) => {
            try {
                return [JSON.parse(data)];
            } catch {
                return [];
            }
        });
}

function eventsOf(envelope) {
    // The stream also carries control frames such as `{}`; only an envelope is an array.
    if (! Array.isArray(envelope)) {
        return [];
    }

    const [header, items] = envelope;

    // The PHP SDK puts the event ID in the envelope header, not in the event itself.
    return (items ?? [])
        .filter(([itemHeader]) => itemHeader?.type === 'event' || itemHeader?.type === 'transaction')
        .map(([, payload]) => (typeof payload === 'string' ? JSON.parse(payload) : payload))
        .map((event) => ({event_id: header?.event_id, ...event}));
}

function collapseVendorFrames(frames) {
    const kept = [];
    let omitted = 0;

    frames.forEach((frame, index) => {
        const isThrowingFrame = index === frames.length - 1;

        if (frame.in_app || isThrowingFrame) {
            if (omitted > 0) {
                kept.push({omitted_vendor_frames: omitted});
                omitted = 0;
            }

            kept.push(frame);
        } else {
            omitted++;
        }
    });

    return kept;
}

function trimStacks(event) {
    if (! Array.isArray(event.exception?.values)) {
        return event;
    }

    return {
        ...event,
        exception: {
            ...event.exception,
            values: event.exception.values.map((exception) => (Array.isArray(exception.stacktrace?.frames)
                ? {...exception, stacktrace: {...exception.stacktrace, frames: collapseVendorFrames(exception.stacktrace.frames)}}
                : exception)),
        },
    };
}

function topInAppFrame(exception) {
    const frames = exception?.stacktrace?.frames ?? [];
    const inApp = frames.filter((frame) => frame.in_app);

    return (inApp.length > 0 ? inApp : frames).at(-1) ?? null;
}

function summary(event) {
    const exception = event.exception?.values?.at(-1);
    const frame = topInAppFrame(exception);

    return {
        event_id: event.event_id,
        type: event.type ?? 'error',
        level: event.level ?? null,
        time: new Date(event.timestamp * 1000).toISOString(),
        workspace: event.server_name ?? null,
        peer: event.contexts?.laravel?.agent_peer ?? null,
        title: exception ? `${exception.type}: ${exception.value}` : (event.message?.formatted ?? event.message ?? event.transaction ?? null),
        where: frame ? `${frame.filename}:${frame.lineno}` : null,
        url: event.request?.url ?? null,
        transaction: event.transaction ?? null,
        trace_id: event.contexts?.trace?.trace_id ?? null,
    };
}

const url = receiverUrl();
const since = sinceTimestamp();
const events = (await readEnvelopes(url))
    .flatMap(eventsOf)
    .filter((event) => args.all || event.server_name === args.workspace)
    .filter((event) => ! args.peer || event.contexts?.laravel?.agent_peer === args.peer)
    .filter((event) => ! args.since || event.timestamp >= since);

// Set process.exitCode, never call process.exit(): stdout to a pipe is asynchronous, and an early exit drops unwritten output.
if (args.id) {
    const event = events.find((candidate) => candidate.event_id === args.id);

    if (event) {
        const {modules, ...rest} = event;
        const shown = args.modules ? event : rest;

        console.log(JSON.stringify(args['full-stack'] ? shown : trimStacks(shown), null, 2));
    } else {
        console.error(`no event ${args.id} for workspace "${args.workspace}" at ${url}`);
        process.exitCode = 1;
    }
} else {
    for (const event of events) {
        console.log(JSON.stringify(summary(event)));
    }

    if (events.length === 0) {
        console.error(`no events for workspace "${args.workspace}" at ${url}${args.all ? '' : ' (pass --all for every workspace)'}`);
    }
}
