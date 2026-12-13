# ServiceHub — Functionality Preservation Matrix

**Rule:** Visual redesign must NOT alter any backend behavior, route, field name, parameter, model relationship, auth guard, or JS event contract listed here. Every item must be re-verified after each screen redesign.

## 1. Authentication & Sessions
| Flow | Route(s) | Guard | Must preserve |
|------|----------|-------|---------------|
| Customer register | `register` | guest | form fields name/email/password/password_confirmation |
| Customer login | `login` | guest | email/password, remember |
| Customer logout | `logout` | auth | POST + CSRF |
| Provider login | `provider.login/store` | guest:provider | email/password |
| Provider logout | `provider.logout` | auth:provider | POST + CSRF |
| Operator login/register | `operator.login/authenticate`, `operator.register/store` | — | email/password/name/phone |
| Operator logout | `operator.logout` | operator | POST + CSRF |
| Admin access | `admin.*` | auth + admin | permission gate |

## 2. Booking Flow
| Step | Route | Form fields / params | Must preserve |
|------|-------|---------------------|---------------|
| Browse catalog | `services.catalog` | query: category, search | filter results |
| Service detail | `services.show` | slug | — |
| Apply (booking) | `services.apply` / `.store` | service_id, name, phone, email, date, time, notes, receipt file | submission + redirect |
| Booking list | `bookings.index` | — | pagination |
| Booking detail | `bookings.show` | id | — |
| Receipt reupload | `bookings.receipt.update` | receipt file | — |
| Admin booking list | `admin.bookings.index` | filters | — |
| Status update | `admin.bookings.update-status` | status | — |
| Payment review | `admin.bookings.review-payment` | payment_status | — |
| Proof review | `admin.bookings.review-proof` | proof_status | — |
| Booking destroy | `admin.bookings.destroy` | — | confirm modal + DELETE |

## 3. Custom Task Flow
| Step | Route | Fields | Must preserve |
|------|-------|--------|---------------|
| Custom task form | `services.custom-task` | task description, name, phone, documents[] | GET page |
| Custom task submit | `services.custom-task.store` | task, applicant_name, applicant_phone, files[] | POST + redirect/flash |

## 4. Document Upload
| Component | IDs / contracts | Must preserve |
|-----------|----------------|---------------|
| `x-doc-slot` | `slot-container-{id}`, `slot-action-{id}` label, `handleDocSlotUpload(event, slotId)` | file staging, border/bg toggle |
| Mobile staged files | `mobileCustomStagedFilesContainer/List/Badge`, `mobileStagedFiles` array | push/splice/render |
| Receipt preview | `[data-receipt-input]`, `[data-receipt-preview]`, `[data-receipt-thumb/name/meta/warning]`, `[data-receipt-remove]` | preview + oversized warning + submit disable |
| Bulk upload button | `mobileCustomFileInput`, `triggerMobileCustomFileInput` | multiple files |

## 5. Tracking
| Flow | Route | Param | Must preserve |
|------|-------|-------|---------------|
| Homepage quick track | JS `handleHomepageQuickTrack` | code → `/bookings/track?code=` (or `/orders/track?code=`) | navigation |
| Track modal | `openTrackModal/handleTrackSubmit` | trackCodeInput → `orders.track?code=` | navigation |
| Order track page | `orders.track` | code query | lookup + status display |

## 6. Service Management (Admin)
| Flow | Route | Must preserve |
|------|-------|---------------|
| Service CRUD | `admin.services.*` | create/edit/delete, image upload/reorder/destroy |
| Provider CRUD | `admin.providers.*` | create/edit/delete, performance view |
| User CRUD | `admin.users.*` | create/edit/delete, bookings view |
| Operator approve/reject/toggle | `admin.operators.*` | state changes + flash |

## 7. Provider Portal
| Flow | Route | Must preserve |
|------|-------|---------------|
| Dashboard | `provider.dashboard` | stats |
| Bookings list/show | `provider.bookings.*` | filters |
| Accept/reject/status | `provider.bookings.accept/reject/status.update` | PATCH + flash |

## 8. Operator Portal
| Flow | Route | Must preserve |
|------|-------|---------------|
| Available tasks | `operator.tasks` | list |
| Assign task | `operator.tasks.assign` | POST |
| Task detail | `operator.task` | documents access |
| Status update | `operator.tasks.status` | PATCH |
| Proof upload | `operator.tasks.proof` | file upload |

## 9. UI Interaction Contracts
| Contract | Implementation | Must preserve |
|----------|---------------|---------------|
| Mobile nav drawer | `toggleMobileNav(open)`, `#mobileNavBackdrop`, `#mobileNavDrawer` | open/close + backdrop |
| Legacy mobile menu | `[data-mobile-open/close/overlay/menu]` | — |
| Admin sidebar | `[data-admin-open/close/sidebar/overlay]` | responsive |
| Confirm delete modal | `[data-confirm-modal/title/message/submit/cancel/delete]` | intercept + confirm |
| FAQ accordion | `x-faq-accordion` / `<details>` | toggle |
| Hero slideshow | `[data-slideshow/slide/indicator/prev/next]` | auto-rotate 6s, manual nav |
| Category pills (mobile) | `.mobile-cat-pill`, `data-category` | filter + active state |
| Mobile search | `#citizenServicesSearchInputMobile` | live filter + clear |

## 10. Verification Checklist (run after each screen)
- [ ] `npm run build` passes
- [ ] `php artisan view:clear` passes
- [ ] `php artisan route:list` unchanged count (104 routes)
- [ ] `php artisan test` — ExampleTest passes (31 tests); no new failures
- [ ] Browser smoke: screen loads 200, all links/buttons functional
- [ ] Responsive: 360, 390, 768, 1366, 1440, 1920 no horizontal overflow
- [ ] No white-on-white / invisible text
- [ ] Form submissions still work (manual)
