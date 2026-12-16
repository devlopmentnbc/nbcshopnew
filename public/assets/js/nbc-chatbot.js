(() => {
    const root = document.querySelector('#nbc-chatbot');
    if (!root) return;
    const $ = s => root.querySelector(s);
    const panel = $('section'), log = $('.thread'), field = $('textarea'), language = $('select');
    const t = (en, si) => language.value === 'si' ? si : en;
    let previous = [], busy = false, expiry, pending;
    function node(parent, tag, text, cls = '') {
        const el = document.createElement(tag);
        el.className = cls;
        el.textContent = text;
        parent.append(el);
        return el;
    }
    function bubble(text, cls = '') {
        while (log.childElementCount >= 40) log.firstElementChild.remove();
        return node(log, 'div', text, 'bubble ' + cls);
    }
    function local(path) {
        if (!path) return null;
        try {
            const url = new URL(path, location.origin);
            return url.origin === location.origin && /^https?:$/.test(url.protocol) ? url.href : null;
        } catch { return null; }
    }
    function card(product) {
        const box = bubble('', 'product');
        if (local(product.image)) {
            const img = node(box, 'img', '');
            img.alt = '';
            img.onerror = () => img.remove();
            img.src = local(product.image);
        }
        node(box, 'strong', product.name);
        if (product.description) node(box, 'div', product.description);
        if (!product.variants.length) node(box, 'div', t('Price and stock unavailable','මිල සහ තොග තොරතුරු නොමැත'), 'variant');
        for (const v of product.variants) {
            const stock = v.available ? t('In stock','තොග ඇත') : t('Out of stock','තොග නැත');
            node(box, 'div', [v.name, v.price || t('Price unavailable','මිල නොමැත'), stock].join(' · '), 'variant');
        }
        if (local(product.url)) node(box, 'a', t('View product','නිෂ්පාදනය බලන්න')).href = local(product.url);
        const choose = node(box, 'button', t('Ingredients','අමුද්‍රව්‍ය'));
        choose.onclick = () => ask(choose.textContent, 'auto', [product.id]);
    }
    function reset() {
        clearTimeout(expiry);
        previous = [];
        log.replaceChildren();
        field.value = '';
        $('.activity').textContent = '';
        panel.lang = language.value;
        $('#nbc-title').textContent = t('NBC • Shopping assistant','NBC • සාප්පු සහායක');
        $('.launch span').textContent = t('Chat with us','අප සමඟ කතා කරන්න');
        $('.close-chat').ariaLabel = t('Close','වසන්න');
        $('.reset').textContent = t('Clear chat','සංවාදය මකන්න');
        $('.support').textContent = t('Customer care','පාරිභෝගික සේවාව');
        $('button[type=submit]').textContent = t('Send','යවන්න');
        field.placeholder = field.ariaLabel = t('Ask about a product…','නිෂ්පාදනයක් ගැන අසන්න…');
        bubble(t('Hello! I can check prices, stock and orders. Try “Show me skin care”. Please keep payment and personal details private.',
            'ආයුබෝවන්! මිල, තොග සහ ඇණවුම් ගැන අසන්න. පුද්ගලික හෝ ගෙවීම් තොරතුරු ඇතුළත් නොකරන්න.'));
        const choices = $('.suggestions');
        choices.replaceChildren();
        for (const [label, action] of [[t('Skin care','සමේ සත්කාර')],[t('Store picks','තේරීම්'),'recommend'],[t('My orders','මගේ ඇණවුම්'),'orders'],[t('Compare these','මේ දෙක සසඳන්න')],[t('Delivery','බෙදාහැරීම')],[t('Returns','ආපසු')],[t('Payments','ගෙවීම්')]]) {
            node(choices,'button',label).onclick = () => ask(label,action);
        }
    }
    async function ask(message, action = 'auto', context = previous) {
        if (busy || !message.trim()) return;
        busy = true;
        clearTimeout(expiry);
        for (const el of root.querySelectorAll('button:not(.close-chat,.launch), select')) el.disabled = true;
        bubble(message,'mine');
        log.scrollTop = log.scrollHeight;
        const activity = $('.activity');
        activity.textContent = t('Checking the store…','පරීක්ෂා කරමින්…');
        pending = new AbortController();
        const timer = setTimeout(() => pending.abort(), 15000);
        try {
            const response = await fetch(root.dataset.endpoint, {
                method:'POST', signal:pending.signal,
                headers:{Accept:'application/json','Content-Type':'application/json','X-CSRF-TOKEN':document.querySelector('meta[name=csrf-token]').content},
                body:JSON.stringify({message,action,previous:context,language:language.value})
            });
            if (!response.ok) throw response.status;
            const data = await response.json();
            const answer = bubble(data.reply);
            for (const link of data.links) if (local(link.url)) node(answer,'a',link.label).href = local(link.url);
            if (data.support) {
                node(answer,'a','customercare@nbc.lk').href = 'mailto:customercare@nbc.lk';
                node(answer,'a',t('Online orders','මාර්ගගත ඇණවුම්')+' · +94 777 630 419').href = 'tel:+94777630419';
            }
            if (data.summary) bubble(t('AI summary','AI සාරාංශය')+'\n'+data.summary);
            if (data.products.length) previous = data.products.map(p => p.id);
            data.products.forEach(card);
            const states = {pending:'පොරොත්තුවෙන්',processing:'සකසමින්',shipped:'යවා ඇත',delivered:'භාරදී ඇත',completed:'සම්පූර්ණයි',cancelled:'අවලංගුයි'};
            for (const order of data.orders) bubble([order.number,t(order.status,states[order.status] || order.status),order.courier_status].filter(Boolean).join(' · '));
        } catch (code) {
            bubble(code === 429 ? t('Please wait a minute before trying again.','මිනිත්තුවකින් නැවත උත්සාහ කරන්න.') :
                code === 419 ? t('Refresh the page to renew your session.','පිටුව නැවත පූරණය කරන්න.') :
                t('I couldn’t reach the store. Please try again.','සම්බන්ධ විය නොහැක. නැවත උත්සාහ කරන්න.'));
            if (!field.value) field.value = message;
        } finally {
            clearTimeout(timer);
            busy = false;
            activity.textContent = '';
            root.querySelectorAll('button,select').forEach(el => el.disabled = false);
            log.scrollTop = log.scrollHeight;
            expiry = setTimeout(reset, 1800000);
        }
    }
    function toggle(open) {
        root.classList.toggle('open',open);
        panel.hidden = !open;
        $('.launch').hidden = open;
        $('.launch').setAttribute('aria-expanded',String(open));
        (open ? field : $('.launch')).focus();
    }
    $('.launch').onclick = () => toggle(true);
    $('.close-chat').onclick = () => toggle(false);
    $('.reset').onclick = reset;
    $('.support').onclick = () => ask(t('Customer care','සහාය'));
    language.onchange = reset;
    root.onkeydown = e => {
        if (e.key === 'Escape') toggle(false);
        if (e.target === field && e.key === 'Enter' && !e.shiftKey && !e.isComposing) {
            e.preventDefault();
            $('form').requestSubmit();
        }
    };
    $('form').onsubmit = e => {
        e.preventDefault();
        if (!busy) { ask(field.value.trim()); field.value = ''; }
    };
    window.addEventListener('pagehide', () => { pending?.abort(); reset(); });
    reset();
})();
