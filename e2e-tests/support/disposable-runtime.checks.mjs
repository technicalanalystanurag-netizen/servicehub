import assert from 'node:assert/strict';
import { existsSync, mkdtempSync, rmSync, writeFileSync } from 'node:fs';
import http from 'node:http';
import net from 'node:net';
import { tmpdir } from 'node:os';
import { join } from 'node:path';
import test from 'node:test';

import {
    QA_RUN_HEADER,
    assertPortAvailable,
    hasExpectedQaRunIdentity,
    probeQaRuntime,
    removeArtifacts,
} from './disposable-runtime.mjs';

async function listenOnLoopback() {
    const server = net.createServer();
    await new Promise((resolve, reject) => {
        server.once('error', reject);
        server.listen(0, '127.0.0.1', resolve);
    });

    const address = server.address();
    assert.ok(address && typeof address === 'object');

    return {
        port: address.port,
        close: () => new Promise((resolve, reject) => {
            server.close((error) => error ? reject(error) : resolve());
        }),
    };
}

test('assertPortAvailable rejects a port that is already occupied', async (context) => {
    const listener = await listenOnLoopback();
    context.after(listener.close);

    await assert.rejects(
        () => assertPortAvailable(listener.port),
        /already in use/i,
    );
});

test('assertPortAvailable accepts a free loopback port', async () => {
    const listener = await listenOnLoopback();
    const port = listener.port;
    await listener.close();

    await assert.doesNotReject(() => assertPortAvailable(port));
});

test('run identity requires the exact per-run token', () => {
    const token = 'f3fda3e0-fb39-4f38-9fe8-65bf273ab111';
    const matching = new Response('', { headers: { [QA_RUN_HEADER]: token } });
    const mismatched = new Response('', { headers: { [QA_RUN_HEADER]: 'another-run' } });

    assert.equal(hasExpectedQaRunIdentity(matching, token), true);
    assert.equal(hasExpectedQaRunIdentity(mismatched, token), false);
    assert.equal(hasExpectedQaRunIdentity(new Response(''), token), false);
});

test('runtime probe rejects a foreign local server without the run token', async (context) => {
    const token = 'f3fda3e0-fb39-4f38-9fe8-65bf273ab111';
    const server = http.createServer((_request, response) => {
        response.writeHead(200, {
            'Connection': 'close',
            'Content-Type': 'text/plain',
        });
        response.end('foreign server');
    });

    await new Promise((resolve, reject) => {
        server.once('error', reject);
        server.listen(0, '127.0.0.1', resolve);
    });

    context.after(() => new Promise((resolve, reject) => {
        server.close((error) => error ? reject(error) : resolve());
    }));

    const address = server.address();
    assert.ok(address && typeof address === 'object');

    assert.equal(
        await probeQaRuntime(`http://127.0.0.1:${address.port}`, token, 1_000),
        false,
    );
});

test('runtime probe accepts the server carrying the exact run token', async (context) => {
    const token = 'f3fda3e0-fb39-4f38-9fe8-65bf273ab111';
    const server = http.createServer((_request, response) => {
        response.writeHead(200, {
            [QA_RUN_HEADER]: token,
            'Connection': 'close',
            'Content-Type': 'text/plain',
        });
        response.end('owned runtime');
    });

    await new Promise((resolve, reject) => {
        server.once('error', reject);
        server.listen(0, '127.0.0.1', resolve);
    });

    context.after(() => new Promise((resolve, reject) => {
        server.close((error) => error ? reject(error) : resolve());
    }));

    const address = server.address();
    assert.ok(address && typeof address === 'object');

    assert.equal(
        await probeQaRuntime(`http://127.0.0.1:${address.port}`, token, 1_000),
        true,
    );
});

test('removeArtifacts attempts every artifact before reporting failures', async () => {
    const root = mkdtempSync(join(tmpdir(), 'servicehub-runtime-test-'));
    const removableFile = join(root, 'removable.txt');
    writeFileSync(removableFile, 'cleanup', 'utf8');

    try {
        // removeArtifacts() throws synchronously, and assert.rejects() does not
        // apply its validator to a synchronous throw, so assert.throws() is the
        // correct assertion here.
        assert.throws(
            () => removeArtifacts([
                { path: root, options: { force: true } },
                { path: removableFile, options: { force: true } },
            ]),
            (error) => error.name === 'AggregateError'
                && Array.isArray(error.errors)
                && error.errors.length === 1,
        );

        assert.equal(existsSync(removableFile), false);
    } finally {
        rmSync(root, { recursive: true, force: true });
    }
});
