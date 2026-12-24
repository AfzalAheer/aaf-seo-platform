# AAF release readiness checklist

## Implemented in the current feature branch
- Buyer dashboard, DB-backed privacy-safe analytics and live KPI refresh.
- Installer purchase-code gate and signed installation/domain-bound entitlements.
- Separate Envato-backed vendor licensing API and password-authenticated vendor control center.
- Vendor license listing, revocation, transfer and signed release publication.
- Buyer signed release manifest and ZIP verification/staging.
- Daily license renewal, update polling and analytics retention scripts.
- Provider lifecycle, event dispatcher, active AddonsAF provider discovery and safer ZIP inspection.

## Required before commercial distribution
- [ ] Publish the CodeCanyon item and configure the exact item ID.
- [ ] Deploy vendor service over HTTPS with dedicated database.
- [ ] Configure private Envato token, signing secret, admin credentials and HMAC key in host secrets.
- [ ] Build buyer package with matching public key and vendor verification URL.
- [ ] Run real Envato purchase-code tests (valid, invalid, wrong item, duplicate, transfer, revoke).
- [ ] Test installer and all migrations on clean MySQL and MariaDB.
- [ ] Test buyer admin permissions and every management form in a real browser.
- [ ] Test root and subdirectory installs on Apache/LiteSpeed and Nginx.
- [ ] Implement and test atomic/rollback-safe update application before enabling one-click updates.
- [ ] Add vendor email announcements/support workflow if required.
- [ ] Complete signed AddonsAF package verification and license-cache cryptographic review.
- [ ] Run Lighthouse/PageSpeed, Core Web Vitals and WCAG 2.2 AA audits on both themes.
- [ ] Generate final CodeCanyon ZIP without secrets, dev fixtures, test artifacts or local storage.
- [ ] Produce complete offline developer/theme/add-on/API/security documentation.
