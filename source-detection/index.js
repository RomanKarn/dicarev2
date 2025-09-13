/* index.js — lead-source + device info logger */
(function (root, factory) {
    if (typeof module === 'object' && module.exports) {
        module.exports = factory();
    } else if (typeof define === 'function' && define.amd) {
        define(factory);
    } else {
        root.detectLeadSource = factory();
    }
})(this, function () {

    /* ---------- 1. Вспомогалки ------------------------------------------ */

    const UA = navigator.userAgent || '';

    function detectOS() {
        if (/windows phone/i.test(UA)) return 'Windows Phone';
        if (/win/i.test(UA)) return 'Windows';
        if (/android/i.test(UA)) return 'Android';
        if (/ipad|iphone|ipod/i.test(UA)) return 'iOS';
        if (/mac/i.test(UA)) return 'macOS';
        if (/linux/i.test(UA)) return 'Linux';
        return 'Другая ОС';
    }

    function detectBrowser() {
        if (/edg/i.test(UA)) return 'Edge';
        if (/opr|opera/i.test(UA)) return 'Opera';
        if (/chrome|crios/i.test(UA)) return 'Chrome';
        if (/firefox|fxios/i.test(UA)) return 'Firefox';
        if (/safari/i.test(UA)) return 'Safari';
        if (/trident|msie/i.test(UA)) return 'IE';
        return 'Другой браузер';
    }

    function moscowTimeISO() {
        return new Date().toLocaleString('sv-SE', { hour12: false, timeZone: 'Europe/Moscow' })
            .replace(' ', 'T');              // «2025-07-22T19:08:55»
    }

    /* ---------- 2. Источник визита -------------------------------------- */

    function detectSource() {
        const params = new URLSearchParams(location.search);
        const utm = (params.get('utm_campaign') || '').toLowerCase();

        if (utm === 'rcy') return 'Траф Яндекс РСЯ';
        if (utm === 'plastic_search') return 'Траф Яндекс поиск';
        if (utm === 'inst') return 'Instagram';

        const ref = document.referrer;
        if (!ref || new URL(ref).origin === location.origin) return 'Прямой заход';

        const seoHosts = ['yandex.', 'google.', 'bing.', 'duckduckgo.', 'mail.ru'];
        return seoHosts.some(h => ref.includes(h)) ? 'SEO трафик' : 'Прямой заход';
    }

    /* ---------- 3. Инъекция hidden-поля --------------------------------- */

    function injectHiddenField(value) {
        const addField = form => {
            if (!form.querySelector('input[name="source_detection"]')) {
                const hidden = document.createElement('input');
                hidden.type = 'hidden';
                hidden.name = 'source_detection';
                hidden.value = value;
                form.appendChild(hidden);
            }
        };

        // формы, что уже есть
        document.querySelectorAll('form').forEach(addField);

        // формы, что появятся позже
        new MutationObserver(muts => muts.forEach(m =>
            m.addedNodes.forEach(node => {
                if (node.nodeType !== 1) return;
                if (node.tagName === 'FORM') addField(node);
                else node.querySelectorAll?.('form').forEach(addField);
            }))
        ).observe(document.documentElement, { childList: true, subtree: true });
    }

    /* ---------- 4. Отправка логов --------------------------------------- */

    function sendVisitRecord(payload) {
        const url = 'https://dikarev.storage.smart-sale.moscow/source-detection/record.php';

        //  try sendBeacon → если нельзя — fetch
        const data = new Blob([new URLSearchParams(payload)], { type: 'application/x-www-form-urlencoded' });
        if (navigator.sendBeacon && navigator.sendBeacon(url, data)) return;

        fetch(url, { method: 'POST', body: data, credentials: 'omit' })
            .catch(() => { /* молча игнорируем, отчёт не критичен */ });
    }

    /* ---------- 5. Запуск ------------------------------------------------ */

    const leadSource = detectSource();

    const visitInfo = {
        os: detectOS(),
        browser: detectBrowser(),
        user_agent: UA,
        source: leadSource,
        time_msk: moscowTimeISO()
    };

    // логируем мгновенно
    sendVisitRecord(visitInfo);

    // и подсовываем hidden-поле
    const ready = document.readyState;
    if (ready === 'loading') {
        document.addEventListener('DOMContentLoaded', () => injectHiddenField(leadSource));
    } else {
        injectHiddenField(leadSource);
    }

    /* ---------- 6. Экспорт ---------------------------------------------- */

    return () => leadSource;
});
