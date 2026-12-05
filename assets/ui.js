(function(){
    'use strict';
    const root=document.documentElement, toggle=document.getElementById('sidebar-toggle');
    const media=window.matchMedia('(max-width:760px)');
    let collapsed=media.matches;
    try { if(!media.matches)collapsed=localStorage.getItem('bookmanager.sidebar')==='collapsed'; } catch (_) {}
    function apply() {
        root.classList.toggle('sidebar-collapsed',collapsed);
        if(toggle) toggle.setAttribute('aria-expanded',String(!collapsed));
    }
    if(toggle) toggle.addEventListener('click',()=>{
        collapsed=!collapsed; apply();
        if(!media.matches) {try {localStorage.setItem('bookmanager.sidebar',collapsed?'collapsed':'expanded');}catch(_){}}
    });
    apply();
    media.addEventListener('change',()=>{collapsed=media.matches;try{if(!media.matches)collapsed=localStorage.getItem('bookmanager.sidebar')==='collapsed';}catch(_){}apply();});
    document.addEventListener('keydown',event=>{
        if((event.ctrlKey||event.metaKey)&&event.key.toLowerCase()==='k'){
            const input=document.getElementById('global-q');
            if(input){event.preventDefault();input.focus();input.select();}
        }
    });
    const dialog=document.getElementById('delete-dialog');
    if(dialog&&typeof dialog.showModal==='function'){
        const form=document.getElementById('delete-form');
        let request=0;
        document.querySelectorAll('[data-delete-confirm]').forEach(link=>link.addEventListener('click',async event=>{
            if(event.ctrlKey||event.metaKey||event.shiftKey||event.altKey)return;
            event.preventDefault();
            const seq=++request;
            try{
                const response=await fetch(link.href,{credentials:'same-origin',cache:'no-store'});
                if(seq!==request)return;
                const doc=new DOMParser().parseFromString(await response.text(),'text/html');
                const version=doc.querySelector('#record-form input[name="version"]');
                const name=doc.querySelector('#record-name');
                if(!response.ok||!version||!name)throw new Error('Confirmación no disponible');
                form.action=link.href;
                form.elements.version.value=version.value;
                form.elements.csrf.value=doc.querySelector('#record-form input[name="csrf"]').value;
                document.getElementById('delete-name').textContent=name.textContent;
                dialog.showModal();
            }catch(_){if(seq===request)window.location.assign(link.href);}
        }));
        document.getElementById('cancel-delete').addEventListener('click',()=>dialog.close());
    }
    document.querySelectorAll('.record-form').forEach(form=>{
        form.addEventListener('submit',event=>{
            if(form.dataset.submitting==='yes'){event.preventDefault();return;}
            form.dataset.submitting='yes';
            form.querySelectorAll('button[type="submit"]').forEach(b=>{b.disabled=true;b.setAttribute('aria-busy','true');});
        });
    });
    window.addEventListener('pageshow',()=>document.querySelectorAll('.record-form').forEach(form=>{
        delete form.dataset.submitting;
        form.querySelectorAll('button[type="submit"]').forEach(b=>{b.disabled=false;b.removeAttribute('aria-busy');});
    }));
})();
