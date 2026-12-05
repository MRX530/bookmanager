(function(){
    'use strict';
    const root=document.documentElement, toggle=document.getElementById('sidebar-toggle');
    const media=window.matchMedia('(max-width:760px)');
    let collapsed=false;
    try { collapsed=!media.matches&&localStorage.getItem('bookmanager.sidebar')==='collapsed'; } catch (_) {}
    function apply() {
        root.classList.toggle('sidebar-collapsed',collapsed);
        if(toggle) toggle.setAttribute('aria-expanded',String(!collapsed));
    }
    if(toggle) toggle.addEventListener('click',()=>{
        collapsed=!collapsed; apply();
        if(!media.matches) {try {localStorage.setItem('bookmanager.sidebar',collapsed?'collapsed':'expanded');}catch(_){}}
    });
    apply();
    document.addEventListener('keydown',event=>{
        if((event.ctrlKey||event.metaKey)&&event.key.toLowerCase()==='k'){
            const input=document.getElementById('global-q');
            if(input){event.preventDefault();input.focus();input.select();}
        }
    });
    const dialog=document.getElementById('delete-dialog');
    if(dialog&&typeof dialog.showModal==='function'){
        const form=document.getElementById('delete-form');
        document.querySelectorAll('[data-delete-confirm]').forEach(link=>link.addEventListener('click',event=>{
            event.preventDefault();
            form.action=link.href;
            document.getElementById('delete-name').textContent=link.dataset.deleteConfirm;
            dialog.showModal();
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
