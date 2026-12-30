'use strict';
const {test} = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const source = fs.readFileSync(require('node:path').join(__dirname,'../../view/adminhtml/web/js/studio-boot.js'),'utf8');

function fixture(hasMarker = true) {
    const classes = new Set(), events = {}, windowEvents = {}, timers = new Map();
    let id = 0, observer;
    const marker = hasMarker ? {dataset:{phase:'loading'}} : null;
    const document = {
        readyState:'loading', documentElement:{classList:{toggle(name,on){if(on) classes.add(name);else classes.delete(name);}}},
        getElementById(name){return name==='del001-studio-boot'?marker:null;},
        addEventListener(name,callback){events[name]=callback;},
        dispatchEvent(event){events[event.type]?.(event);}
    };
    const window = {setTimeout(fn,ms){timers.set(++id,{fn,ms});return id;},clearTimeout(key){timers.delete(key);},
        addEventListener(name,callback){windowEvents[name]=callback;},
        getComputedStyle(el){return {backgroundColor:'rgb(21, 25, 34)',color:el.dataset.ink==='light'?'rgb(255, 255, 255)':'rgb(48, 48, 48)'};}};
    class MutationObserver { constructor(fn){observer=fn;} observe(){} disconnect(){} }
    class Event { constructor(type){this.type=type;} }
    vm.runInNewContext(source,{window,document,MutationObserver,Event});
    const advance = ms=>{for(const [key,timer] of [...timers]){if(timer.ms===ms){timers.delete(key);timer.fn();}}};
    return {marker,classes,events,windowEvents,boot:window.del001StudioBoot,advance,observer};
}

test('early loader corrects dark text and releases on React readiness',()=>{
    const f=fixture();
    assert.ok(f.classes.has('del001-studio-boot-enabled'));
    assert.equal(f.marker.dataset.ink,'light');
    assert.equal(f.marker.dataset.phase,'loading');
    f.boot.finish();
    assert.equal(f.marker.dataset.phase,'idle');
    assert.equal(f.classes.size,0);
    f.advance(12000);
    assert.equal(f.boot.late(),false);
});

test('boot watchdog reveals the form, then accepts a late Studio',()=>{
    const f=fixture();let timedOut=false;
    f.events['del001:studio-timeout']=()=>{timedOut=true;};
    f.advance(12000);
    assert.equal(timedOut,true);assert.equal(f.boot.late(),true);assert.equal(f.classes.size,0);
    f.events.pointerdown({target:{closest:()=>null}});assert.equal(f.boot.touched(),false);
    f.events.keydown({target:{closest:()=>({})}});assert.equal(f.boot.touched(),true);
    f.boot.finish();
    assert.equal(f.marker.dataset.phase,'idle');assert.equal(f.classes.size,0);
    f.boot.saving();assert.equal(f.marker.dataset.phase,'saving');
});

test('a real failure stays failed',()=>{
    const f=fixture();f.boot.fail();
    f.boot.finish();f.boot.saving();
    assert.equal(f.marker.dataset.phase,'failed');assert.equal(f.classes.size,0);
});

test('save guard releases after interrupted navigation or back-forward cache',()=>{
    const f=fixture();f.boot.finish();f.boot.saving();
    assert.equal(f.marker.dataset.phase,'saving');assert.equal(f.classes.size,1);
    f.advance(20000);assert.equal(f.marker.dataset.phase,'idle');assert.equal(f.classes.size,0);
    f.boot.saving();f.windowEvents.pageshow({persisted:true});
    assert.equal(f.marker.dataset.phase,'idle');assert.equal(f.classes.size,0);
});

test('other configuration sections have no loader after DOM ready',()=>{
    const f=fixture(false);f.events.DOMContentLoaded();
    assert.equal(f.classes.size,0);f.boot.saving();assert.equal(f.classes.size,0);
});
