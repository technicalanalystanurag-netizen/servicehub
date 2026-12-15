export const DEFAULT_QA_LIFECYCLE_TRACKING_CODE = 'TDP-QA01-0001';

const QA_TRACKING_CODE_PATTERN = /^TDP-QA\d{2}-\d{4}$/;

/**
 * Resolves the one QA booking the lifecycle suite is allowed to mutate.
 *
 * The pin is explicit so a lifecycle run can never silently select a
 * different seeded booking after earlier runs change the eligible set.
 */
export function requireQaLifecycleTrackingCode(value) {
    const trackingCode = typeof value === 'string' ? value.trim() : '';

    if (!trackingCode) {
        throw new Error(
            'E2E_QA_TRACKING_CODE is required; pin the lifecycle fixture to one seeded QA tracking code.',
        );
    }

    if (!QA_TRACKING_CODE_PATTERN.test(trackingCode)) {
        throw new Error(
            `E2E_QA_TRACKING_CODE must match the seeded QA namespace (TDP-QAxx-xxxx), got: ${trackingCode}`,
        );
    }

    return trackingCode;
}
