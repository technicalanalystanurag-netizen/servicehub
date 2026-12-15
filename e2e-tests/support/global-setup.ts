import {
    QA_RUN_HEADER,
    hasExpectedQaRunIdentity,
} from './disposable-runtime.mjs';

/**
 * Refuses to start the suite unless the target is the exact disposable QA
 * runtime issued for this run.
 */
export default async function globalSetup(): Promise<void> {
    const token = process.env.E2E_RUN_TOKEN?.trim() ?? '';
    const baseUrl = process.env.E2E_BASE_URL?.trim() ?? '';

    if (!token) {
        throw new Error('E2E_RUN_TOKEN is required; the E2E suite cannot verify server ownership.');
    }
    if (!baseUrl) {
        throw new Error('E2E_BASE_URL is required; the E2E suite cannot verify server ownership.');
    }

    const response = await fetch(baseUrl, {
        redirect: 'manual',
        signal: AbortSignal.timeout(10_000),
    });
    const hasIdentity = hasExpectedQaRunIdentity(response, token);

    await response.arrayBuffer().catch(() => undefined);

    if (!hasIdentity) {
        const receivedToken = response.headers.get(QA_RUN_HEADER);
        throw new Error(
            `The E2E target is not the server started for this run `
            + `(expected token ${token}, received ${receivedToken ?? 'none'}).`,
        );
    }
}
