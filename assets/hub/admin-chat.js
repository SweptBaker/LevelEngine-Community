(() => {
    'use strict';
    let history = document.getElementById('adminchat-history');
    const status = document.getElementById('adminchat-recent');
    const form = document.getElementById('adminchat-compose');
    const view = document.querySelector('[data-adminchat-live]');
    if (!history || !status || !form || !view || view.dataset.adminchatLive !== 'yes') return;
    const scroller = node => node.querySelector('[data-ac-scroll]');
    const followEnd = node => { if (node) node.scrollTop = node.scrollHeight; };
    followEnd(scroller(history));
    if (typeof fetch !== 'function' || typeof DOMParser !== 'function') return;
    let waiting = false;
    const timer = setInterval(async () => {
        if (document.hidden || waiting) return;
        waiting = true;
        try {
            const response = await fetch('/hub/adminchat', {credentials:'same-origin',cache:'no-store',redirect:'error'});
            if ([401,403,404].includes(response.status)) {
                clearInterval(timer);
                history.replaceChildren();
                form.hidden = true;
                status.hidden = false;
                status.classList.add('ac-access-error');
                status.textContent = 'Nie masz już dostępu do AdminChatu.';
                return;
            }
            if (!response.ok) return;
            const incoming = new DOMParser().parseFromString(await response.text(),'text/html').getElementById('adminchat-history');
            if (!incoming || history.isEqualNode(incoming) || history.contains(document.activeElement)) return;
            const oldBox=scroller(history), newBox=scroller(incoming);
            const top=oldBox?.scrollTop||0;
            const follow=!oldBox||oldBox.scrollHeight-oldBox.clientHeight-top<45;
            const previous=oldBox&&!follow?[...oldBox.querySelectorAll('[data-ac-id]')]
                .find(n=>n.getBoundingClientRect().bottom>=oldBox.getBoundingClientRect().top):null;
            const offset=previous?previous.getBoundingClientRect().top-oldBox.getBoundingClientRect().top:0;
            history.replaceWith(incoming);
            history=incoming;
            if(follow)followEnd(newBox);
            else if(newBox){
                newBox.scrollTop=top;
                const same=previous?[...newBox.querySelectorAll('[data-ac-id]')].find(n=>n.dataset.acId===previous.dataset.acId):null;
                if(same)newBox.scrollTop+=same.getBoundingClientRect().top-newBox.getBoundingClientRect().top-offset;
            }
            status.hidden=false;
            status.textContent='Historia odświeżona.';
        } catch (_) {
            // Posting and manual refresh remain available.
        } finally { waiting = false; }
    },12000);
})();
