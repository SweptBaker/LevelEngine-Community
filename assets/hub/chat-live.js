(() => {
    'use strict';
    const list=document.querySelector('[data-poll]');if(!list||!list.dataset.poll)return;
    const form=document.querySelector('.message-compose');
    const csrf=form?.elements.csrf?.value;
    const make=(tag,className='',value='')=>{const el=document.createElement(tag);if(className)el.className=className;if(value)el.textContent=value;return el;};
    const preview=form?.querySelector('[data-reply-preview]');
    const input=form?.elements.body;
    let pending=false,sending=false,revision=0;

    function resetReply(){if(form){form.elements.reply_to.value='';preview.hidden=true;}}
    form?.querySelector('[data-reply-cancel]')?.addEventListener('click',()=>{resetReply();input.focus();});
    list.addEventListener('click',event=>{const button=event.target.closest('[data-reply]');if(!button||!form||form.hidden)return;
        const article=button.closest('[data-message]');form.elements.reply_to.value=article.dataset.message;
        preview.querySelector('strong').textContent=article.querySelector('.byline a')?.textContent||'wiadomości';preview.hidden=false;input.focus();});


    function report(id) {
        const details=make('details','report');details.append(make('summary','','Zgłoś'));
        const reportForm=make('form','stack');reportForm.method='post';
        for(const [name,value] of Object.entries({csrf,action:'report',item:id,kind:'message'})){
            const hidden=make('input');Object.assign(hidden,{type:'hidden',name,value});reportForm.append(hidden);
        }
        const reason=make('input');Object.assign(reason,{name:'reason',type:'text',maxLength:300,placeholder:'Powód zgłoszenia',required:true});reason.setAttribute('aria-label','Powód zgłoszenia');
        reportForm.append(reason,make('button','button secondary','Wyślij zgłoszenie'));details.append(reportForm);return details;
    }
    function bodyMarkup(row) {
        const text=make('p','body-text message-text');
        const mentions=new Map(Object.entries(row.mentions||{}));
        let offset=0;
        for(const match of row.body.matchAll(/(?<![\p{L}\p{N}_.%+@-])(@[a-z0-9_]{3,50})(?![a-z0-9_])/giu)){
            const id=mentions.get(match[0].slice(1).toLowerCase());
            if(!id)continue;
            const label=make('a','player-mention',match[0]);
            label.href='/hub/gracz/'+encodeURIComponent(id);
            text.append(document.createTextNode(row.body.slice(offset,match.index)),label);
            offset=match.index+match[0].length;
        }
        text.append(document.createTextNode(row.body.slice(offset)));
        return text;
    }
    function badge(row) {
        const pin=row.game_badge;
        return pin&&typeof pin.title==='string'&&/^[a-f0-9]{64}$/.test(pin.version||'')&&
            /^\/(?:assets\/hub\/levelbadges\/[a-z0-9][a-z0-9-]{0,47}|uploads\/game-badges\/[a-f0-9]{32})\.png$/.test(pin.icon||'')?pin:null;
    }
    const pinVersion=row=>badge(row)?.version||'';
    const sameMarkup=(element,row)=>element&&element.dataset.quote===String(row.reply?.id||0)&&
        (element.dataset.gamePin||'')===pinVersion(row);
    function markup(row) {
        const sender=String(row.sender_id);const mine=sender===list.dataset.viewer;
        const article=make('article',mine?'message mine':'message');article.id='wiadomosc-'+row.id;article.dataset.message=row.id;article.dataset.quote=row.reply?.id||0;article.dataset.gamePin=pinVersion(row);
        const name=(row.display_name||'').trim()||row.username;
        const by=make('div','byline');const avatar=make('span','avatar',Array.from(name)[0]?.toLocaleUpperCase()||'?');avatar.setAttribute('aria-hidden','true');
        if(/^\/uploads\/avatars\/[A-Za-z0-9._-]+$/.test(row.avatar||'')) {const img=make('img');img.src=row.avatar;img.alt='';avatar.replaceChildren(img);}
        const author=make('div');const link=make('a','',name);link.href='/hub/gracz/'+encodeURIComponent(sender);author.append(link);const pin=badge(row);if(pin){const img=make('img','lgb-name-pin');Object.assign(img,{src:pin.icon,alt:'Odznaka: '+pin.title,title:pin.title,width:22,height:22});author.append(img);}author.append(make('time','',String(row.created_at).slice(0,16)));by.append(avatar,author);article.append(by);
        if(row.reply){const quote=make('blockquote','message-quote');quote.append(make('b','',(row.reply.display_name||'').trim()||row.reply.username),document.createTextNode(row.reply.body));article.append(quote);}
        const tools=make('div','message-tools');const reply=make('button','text-action','Odpowiedz');reply.type='button';reply.dataset.reply='';reply.hidden=!form;tools.append(reply);
        if(!mine&&csrf)tools.append(report(row.id));article.append(bodyMarkup(row),tools);return article;
    }
    function render(messages,alwaysFollow=false) {
        if(!Array.isArray(messages))return;
        const old=new Map(Array.from(list.querySelectorAll('[data-message]'),element=>[element.dataset.message,element]));
        const oldIds=[...old.keys()];const unchanged=messages.length===old.size&&messages.every((row,index)=>String(row.id)===oldIds[index]&&sameMarkup(old.get(String(row.id)),row));
        if(unchanged)return;
        const follow=alwaysFollow||list.scrollHeight-list.scrollTop-list.clientHeight<45;
        const position=list.scrollTop;
        const nodes=messages.map(row=>{const before=old.get(String(row.id));return sameMarkup(before,row)?before:markup(row);});
        if(!nodes.length)nodes.push(make('p','empty','Tu pojawią się wiadomości.'));
        list.replaceChildren(...nodes);list.scrollTop=follow?list.scrollHeight:position;
    }
    async function poll() {
        if(document.hidden||pending||sending||list.querySelector('details[open]'))return;
        pending=true;const state=revision;
        try {
            const response=await fetch(list.dataset.poll,{cache:'no-store',credentials:'same-origin',signal:AbortSignal.timeout(6000)});
            if(state!==revision)return;
            if(response.status===401||response.status===404){unavailable();return;}
            if(response.ok){const {messages}=await response.json();if(state===revision&&!list.querySelector('details[open]'))render(messages);}
        }catch{/* Następna próba nastąpi automatycznie. */}finally{pending=false;}
    }
    if(form) {
        const endpoint=form.getAttribute('action')||window.location.href;
        const feedback=form.querySelector('[data-chat-error]');const button=form.querySelector(':scope > button:last-child');
        const directMessage=form.hasAttribute('data-messenger-compose');
        const hardwareKeyboard=window.matchMedia('(any-pointer: fine)');
        input.addEventListener('keydown',event=>{
            const sendShortcut=event.ctrlKey||(directMessage&&hardwareKeyboard.matches&&!event.shiftKey&&!event.altKey&&!event.metaKey);
            if(event.key==='Enter'&&sendShortcut&&!event.isComposing){event.preventDefault();form.requestSubmit();}
        });
        form.addEventListener('submit',async event=>{
            event.preventDefault();if(sending)return;sending=true;revision++;feedback.hidden=true;
            const payload=new FormData(form);if(button)button.disabled=true;input.readOnly=true;
            try {
                const response=await fetch(endpoint,{method:'POST',headers:{Accept:'application/json'},body:payload,credentials:'same-origin',cache:'no-store',signal:AbortSignal.timeout(9000)});
                if(response.status===401||response.redirected)throw new Error('Zaloguj się ponownie, aby wysłać wiadomość.');
                const fallback='Nie udało się potwierdzić wysyłki. Spróbuj ponownie za chwilę.';
                const isJson=/^application\/json(?:[;\s]|$)/i.test(response.headers.get('Content-Type')||'');
                const data=isJson?await response.json().catch(()=>null):null;
                if(!response.ok)throw new Error(data?.error||fallback);
                if(!Array.isArray(data?.messages)||!/^([a-f0-9]{32})$/.test(data.client_key||''))throw new Error(fallback);
                input.value='';form.elements.client_key.value=data.client_key;resetReply();render(data.messages,true);
            }catch(error){feedback.hidden=false;feedback.textContent=error.name==='TimeoutError'?'Połączenie wygasło. Możesz ponowić wysyłkę.':error instanceof TypeError?'Brak połączenia z czatem. Spróbuj ponownie.':error.message;}
            finally{sending=false;if(button)button.disabled=false;input.readOnly=false;input.focus();}
        });
    }
    list.scrollTop=list.scrollHeight;
    let source=null,probe=0,renew=0,disabled=false,lastRetry=0;
    function stopStream(){
        if(source)source.close();
        source=null;
        clearTimeout(probe);
        clearTimeout(renew);
    }
    function unavailable(){
        disabled=true;
        stopStream();
        clearInterval(timer);
        if(form)form.hidden=true;
        list.replaceChildren(make('p','empty','Rozmowa jest niedostępna. Odśwież stronę.'));
    }
    function fallback(){
        stopStream();lastRetry=Date.now();
        poll();
    }
    function startStream(){
        if(disabled||document.hidden||source||!window.EventSource||!list.dataset.live)return;
        const connection=new EventSource(list.dataset.live);
        source=connection;
        probe=setTimeout(()=>{if(source===connection)fallback();},2700);
        connection.addEventListener('ready',()=>clearTimeout(probe));
        connection.addEventListener('messages',event=>{
            if(source!==connection||sending||list.querySelector('details[open]'))return;
            try{render(JSON.parse(event.data).messages);}catch{}
        });
        connection.addEventListener('notices',event=>{
            if(source!==connection)return;
            try{
                const {unread}=JSON.parse(event.data);
                const bell=document.querySelector('[data-notices-count]');
                if(bell&&Number.isInteger(unread)&&unread>=0){bell.textContent=String(unread);bell.hidden=unread===0;}
            }catch{}
        });
        connection.addEventListener('unavailable',unavailable);
        connection.addEventListener('retry_later',fallback);
        connection.addEventListener('renew',()=>{
            if(source!==connection)return;
            stopStream();
            renew=setTimeout(startStream,200);
        });
        connection.onerror=()=>{if(source===connection)fallback();};
    }
    const timer=setInterval(()=>{
        if(disabled||document.hidden||source)return;
        poll();
        if(Date.now()-lastRetry>30000)startStream();
    },2000);
    document.addEventListener('visibilitychange',()=>{
        if(document.hidden)stopStream();
        else if(!disabled){poll();startStream();}
    });
    window.addEventListener('pagehide',stopStream);
    window.addEventListener('pageshow',startStream);
    startStream();
})();
