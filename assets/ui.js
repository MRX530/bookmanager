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
