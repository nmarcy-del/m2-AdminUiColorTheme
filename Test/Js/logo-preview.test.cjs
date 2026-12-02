'use strict';
const {test} = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');
const source = fs.readFileSync(path.join(__dirname, '../../view/adminhtml/web/js/preview-state.js'), 'utf8');
const limits = {maxBytes: 4 * 1024 * 1024, maxDimension: 2048};
const png = Buffer.from('89504e470d0a1a0a0000', 'hex');
const jpeg = Buffer.from('ffd8ffe00000000000', 'hex');
const selection = (bytes=png, type='image/png') => ({type, size:bytes.length, bytes});
const uri = file => `data:${file.type};base64,${file.bytes.toString('base64')}`;

function harness() {
    let state, changes=0, sequence=0;
    const readers=[], images=[], timers=new Map();
    class Reader {
        constructor() { this.readyState=0; readers.push(this); }
        readAsDataURL(file) { this.file=file; this.readyState=1; }
        complete(value=uri(this.file)) { this.result=value; this.readyState=2; this.onload?.(); }
        abort() { this.aborted=true; this.readyState=2; this.onabort?.(); }
    }
    class Image {
        constructor() { images.push(this); }
        removeAttribute(name) { assert.equal(name,'src'); this.src=''; }
        complete(width=1,height=1) { this.naturalWidth=width; this.naturalHeight=height; this.onload?.(); }
    }
    vm.runInNewContext(source, {define: (_,factory)=>{state=factory();}, FileReader:Reader, Image, atob,
        setTimeout: (fn,delay)=>{timers.set(++sequence,{fn,delay});return sequence;}, clearTimeout:id=>timers.delete(id)});
    const previews=state.localLogoPreviews(limits,()=>changes++);
    return {previews,readers,images,timers,changes:()=>changes};
}

test('bounded PNG and JPEG previews are independently decoded, cached and notify once per selection', () => {
    const h=harness(), admin=selection(), login=selection(jpeg,'image/jpeg');
    const a=h.previews.get('admin',admin), b=h.previews.get('login',login);
    assert.equal(a.mode,'pending'); assert.equal(a.url,null); assert.equal(b.mode,'pending');
    assert.equal(h.previews.get('admin',admin),a); assert.equal(h.readers.length,2);
    h.readers[0].complete(); assert.equal(h.images[0].src,uri(admin));
    assert.equal(a.mode,'pending'); h.images[0].complete(2048,2048);
    assert.equal(a.mode,'local'); assert.equal(a.url,uri(admin)); assert.equal(b.mode,'pending');
    h.readers[1].complete(); h.images[1].complete(1,1);
    assert.equal(b.mode,'local'); assert.equal(b.url,uri(login)); assert.equal(h.changes(),2);
    assert.equal(h.timers.size,0); assert.equal(h.images[0].src,'');
});

test('invalid sizes, SVG, wrong data type and spoofed raster signatures are rejected before decoding', () => {
    const h=harness();
    for (const file of [{type:'image/png',size:0},{type:'image/jpeg',size:limits.maxBytes+1},selection(png,'image/svg+xml')]) {
        assert.equal(h.previews.get('admin',file).mode,'invalid');
    }
    assert.equal(h.readers.length,0);
    const bad=selection(Buffer.from('<svg></svg>'));
    const a=h.previews.get('admin',bad); h.readers[0].complete();
    assert.equal(a.mode,'invalid'); assert.equal(h.images.length,0);
    const b=h.previews.get('admin',selection()); h.readers[1].complete('data:image/svg+xml;base64,'+png.toString('base64'));
    assert.equal(b.mode,'invalid');
    const c=h.previews.get('admin',selection()); h.readers[2].complete('data:image/png;base64,AAAA');
    assert.equal(c.mode,'invalid'); assert.equal(h.images.length,0);
});

test('known invalid decoded dimensions reject while decode failure is preview unavailable', () => {
    const h=harness();
    const a=h.previews.get('admin',selection()); h.readers[0].complete(); h.images[0].complete(2049,1);
    assert.equal(a.mode,'invalid'); assert.equal(a.url,null);
    const b=h.previews.get('admin',selection()); h.readers[1].complete(); h.images[1].onerror();
    assert.equal(b.mode,'unavailable'); assert.equal(b.url,null);
    assert.equal(h.changes(),2); assert.equal(h.timers.size,0);
});

test('read errors, aborts and timeout release pending state without declaring the file invalid', () => {
    const h=harness();
    const a=h.previews.get('admin',selection()); h.readers[0].onerror(); assert.equal(a.mode,'unavailable');
    const b=h.previews.get('admin',selection()); h.readers[1].onabort(); assert.equal(b.mode,'unavailable');
    const c=h.previews.get('login',selection()); const timer=[...h.timers.values()][0];
    assert.equal(timer.delay,8000); timer.fn(); assert.equal(c.mode,'unavailable');
    assert.equal(h.readers[2].aborted,true); assert.equal(h.timers.size,0); assert.equal(h.changes(),3);
});

test('reselection, clear and pagehide cancel old reads and decodes, including delayed callbacks', () => {
    const h=harness(), old=selection(), next=selection(), last=selection();
    h.previews.get('admin',old); const staleRead=h.readers[0].onload;
    const a=h.previews.get('admin',next); assert.equal(h.readers[0].aborted,true); staleRead();
    assert.equal(h.images.length,0); h.readers[1].complete(); const staleDecode=h.images[0].onload;
    const b=h.previews.get('admin',last); staleDecode();
    assert.equal(a.url,null); assert.equal(b.mode,'pending'); assert.equal(h.changes(),0);
    assert.equal(h.previews.get('admin',null,true).mode,'native'); assert.equal(h.readers[2].aborted,true);
    const c=h.previews.get('login',last); h.readers[3].complete(); h.images[1].complete();
    assert.equal(c.mode,'local'); h.previews.clear(); assert.equal(c.url,null); assert.equal(h.timers.size,0);
    assert.equal(h.previews.get('login',last).mode,'pending'); assert.equal(h.readers.length,5); h.previews.clear();
});
