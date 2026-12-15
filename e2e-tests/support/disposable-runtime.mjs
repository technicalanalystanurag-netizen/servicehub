import { readFileSync, rmSync } from 'node:fs';
import net from 'node:net';

export const QA_RUN_HEADER = 'X-ServiceHub-Qa-Run';

const CLEANUP_ATTEMPTS = 10;
const CLEANUP_RETRY_BASE_MS = 200;

/**
 * Synchronous sleep used only inside the bounded cleanup retry loop, where
 * cleanup must also work from process signal handlers.
 */
export function sleepSync(ms) {
    Atomics.wait(new Int32Array(new SharedArrayBuffer(4)), 0, 0, ms);
}

/**
 * Verifies that a TCP port can still be bound on the loopback interface.
 *
 * This closes the common "explicit port is already serving another app" case
 * before migrations or Playwright are started. The per-run response token is
 * the second boundary: even if another process wins the port after this
 * check, the runner will not accept that process as its own server.
 */
export async function assertPortAvailable(port, host = '127.0.0.1') {
    const numericPort = Number(port);
    if (!Number.isInteger(numericPort) || numericPort < 1 || numericPort > 65_535) {
        throw new Error(`E2E_SERVER_PORT must be an integer between 1 and 65535, got: ${port}`);
    }

    await new Promise((resolvePort, rejectPort) => {
        const probe = net.createServer();
        probe.unref();
        probe.once('error', (error) => {
            rejectPort(new Error(
                `E2E server port ${numericPort} is already in use or unavailable.`,
                { cause: error },
            ));
        });
        probe.listen(numericPort, host, () => {
            probe.close((error) => {
                if (error) {
                    rejectPort(error);
                    return;
                }

                resolvePort();
            });
        });
    });
}

/** Requires the response to carry the exact token issued to this run. */
export function hasExpectedQaRunIdentity(response, token) {
    return response.headers.get(QA_RUN_HEADER) === token;
}

/**
 * Probes a local runtime and accepts it only when it proves ownership of this
 * run with the exact per-run token.
 *
 * A successful TCP connection or HTTP status is not enough: another local
 * application may already own the selected port.
 */
export async function probeQaRuntime(baseUrl, token, timeoutMs = 5_000) {
    if (typeof token !== 'string' || token.trim() === '') {
        return false;
    }

    try {
        const response = await fetch(baseUrl, {
            signal: AbortSignal.timeout(timeoutMs),
            redirect: 'manual',
        });
        const hasIdentity = hasExpectedQaRunIdentity(response, token);

        // Consume the bounded probe response so the connection does not keep
        // the disposable server's event loop alive after readiness succeeds.
        await response.arrayBuffer().catch(() => undefined);

        return response.status < 500 && hasIdentity;
    } catch {
        // Connection refused or the probe timed out until artisan serve binds.
        return false;
    }
}

/**
 * Removes one path, retrying on transient Windows sharing violations caused
 * by a just-stopped process.
 */
export function removeWithRetry(path, options) {
    let lastError;
    for (let attempt = 1; attempt <= CLEANUP_ATTEMPTS; attempt += 1) {
        try {
            rmSync(path, options);
            return;
        } catch (error) {
            lastError = error;
            if (attempt < CLEANUP_ATTEMPTS) {
                sleepSync(Math.min(1_000, CLEANUP_RETRY_BASE_MS * attempt));
            }
        }
    }

    throw lastError;
}

/**
 * Returns the SQLite sidecar files that belong to a database path.
 *
 * A process that is killed in the middle of a transaction leaves a rollback
 * journal behind, and a WAL database leaves `-wal` and `-shm` files. Those
 * files are part of the disposable runtime, so they have to be removed with
 * the database itself; a surviving `-wal` file can also retain data.
 */
export function sqliteSidecarPaths(databasePath) {
    return [`${databasePath}-journal`, `${databasePath}-wal`, `${databasePath}-shm`];
}

/**
 * Attempts every cleanup target before reporting failures.
 *
 * A locked SQLite file must not prevent the storage directory, heartbeat, or
 * report directories from being removed.
 */
export function removeArtifacts(artifacts) {
    const errors = [];

    for (const artifact of artifacts) {
        try {
            removeWithRetry(artifact.path, artifact.options);
        } catch (error) {
            errors.push(error);
        }
    }

    if (errors.length > 0) {
        throw new AggregateError(errors, 'One or more disposable E2E artifacts could not be removed.');
    }
}

/**
 * Reads a simple environment value without treating comments or quotes as
 * part of the value. This intentionally supports only the scalar forms used
 * by the disposable runner; it is not a general dotenv parser.
 */
export function readEnvValue(envPath, key) {
    let contents;
    try {
        contents = readFileSync(envPath, 'utf8');
    } catch {
        return '';
    }

    const escapedKey = key.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
    const match = contents.match(new RegExp(`^\\s*(?:export\\s+)?${escapedKey}\\s*=\\s*(.*?)\\s*$`, 'm'));
    if (!match) {
        return '';
    }

    let value = match[1];
    if (
        (value.startsWith('"') && value.endsWith('"'))
        || (value.startsWith("'") && value.endsWith("'"))
    ) {
        value = value.slice(1, -1);
    } else {
        value = value.replace(/\s+#.*$/, '').trim();
    }

    return value;
}

/** Validates the shared QA fixture credential before any child is started. */
export function assertQaPassword(password) {
    if (typeof password !== 'string' || password.trim().length < 12) {
        throw new Error('QA_DEMO_PASSWORD is required and must contain at least 12 characters.');
    }
}
