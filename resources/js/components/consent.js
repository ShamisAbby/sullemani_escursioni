/**
 * Analytics are loaded only after explicit consent (GDPR / Garante Privacy).
 * Technical cookies (session, CSRF) do not require consent.
 */
document.addEventListener('alpine:init', () => {
    window.Alpine.data('cookieConsent', (measurementId) => ({
        visible: false,
        init() {
            if (!measurementId) return;
            let choice = null;
            try { choice = localStorage.getItem('cookie-consent'); } catch (e) { /* storage unavailable */ }
            if (choice === 'granted') this.load();
            else if (choice !== 'denied') this.visible = true;
            window.addEventListener('open-cookie-preferences', () => { this.visible = true; });
        },
        save(value) {
            try { localStorage.setItem('cookie-consent', value); } catch (e) { /* ignore */ }
            this.visible = false;
            if (value === 'granted') this.load();
        },
        load() {
            if (window.__gaLoaded) return;
            window.__gaLoaded = true;
            const s = document.createElement('script');
            s.async = true;
            s.src = `https://www.googletagmanager.com/gtag/js?id=${measurementId}`;
            document.head.appendChild(s);
            window.dataLayer = window.dataLayer || [];
            window.gtag = function () { window.dataLayer.push(arguments); };
            window.gtag('js', new Date());
            window.gtag('config', measurementId, { anonymize_ip: true });
        },
    }));
});
