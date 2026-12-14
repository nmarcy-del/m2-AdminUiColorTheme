import { test } from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { runInNewContext } from 'node:vm';
import { draftOf, serialize, parseDraft, changed, validTitle, validColor } from '../../theme-studio/src/draft.ts';
const source = {preset:'dark', title:'Existing title', presetWritable:true, titleWritable:true, titleAlignment:'', alignmentWritable:true,
    adminLogoSize:{width:{path:'width',value:'64',writable:true,max:88},height:{path:'height',value:'32',writable:true,max:41}},
    presets:[{value:'dark'},{value:'nord-blue'}], fields:[{token:'page-background',value:'#123456',writable:true},
        {token:'login-text',value:'',writable:true}]};
const make = () => ({version:1,preset:'nord-blue',title:'<b>Literal</b>',colors:{'page-background':'','login-text':'#fff'}});
test('portable round trip preserves blank inheritance and literal title',()=>{
    const draft=draftOf(source); assert.deepEqual(parseDraft(serialize(draft),source),draft);
    const next=parseDraft(JSON.stringify(make()),source); assert.equal(next.title,'<b>Literal</b>');
    assert.equal(next.colors['page-background'],''); assert.equal(next.preset,'nord-blue'); assert.ok(changed(next,draft));
});
test('Native Extended presets round trip with the existing portable schema',()=>{
    const config=JSON.parse(readFileSync(new URL('../Fixture/preview-config.json', import.meta.url), 'utf8'));
    const presets=Object.keys(config.bases).map(value=>({value}));
    for (const color of ['red','green','blue','orange']) {
        const preset='native-extended-'+color;
        const next={...source,presets,preset};
        assert.deepEqual(parseDraft(serialize(draftOf(next)),{...source,presets}),draftOf(next));
    }
});
test('rejects unsupported versions, unknown keys, missing fields, noncolors and invalid titles',()=>{
    const cases=[{...make(),version:3},{...make(),version:2,titleAlignment:'center;display:none'},{...make(),logo:'url'},{...make(),preset:'unknown'},
        {...make(),title:'a\u0000b'},{...make(),title:'x'.repeat(121)}, {...make(),colors:{}},
        {...make(),colors:{'page-background':'url(javascript:x)','login-text':''}},
        {...make(),colors:{'page-background':'#fff','unknown':'#123456'}}];
    cases.forEach(value=>assert.throws(()=>parseDraft(JSON.stringify(value),source)));
    assert.throws(()=>parseDraft('x'.repeat(65537),source));
    assert.throws(()=>parseDraft('{"version":1,"preset":"dark","title":"x","colors":{"__proto__":"#fff","login-text":""}}',source));
});
test('read-only native values cannot be changed by an import',()=>{
    assert.throws(()=>parseDraft(JSON.stringify(make()),{...source,presetWritable:false}));
    assert.throws(()=>parseDraft(JSON.stringify(make()),{...source,titleWritable:false}));
    assert.throws(()=>parseDraft(JSON.stringify(make()),{...source,fields:source.fields.map(f=>({...f,writable:false}))}));
    assert.deepEqual(parseDraft(serialize(draftOf(source)),{...source,presetWritable:false,titleWritable:false}),draftOf(source));
});
test('version 2 carries alignment; version 1 leaves it unchanged and read-only is respected',()=>{
    const v2={...make(),version:2,titleAlignment:'center'};
    assert.equal(parseDraft(JSON.stringify(v2),source).titleAlignment,'center');
    assert.equal(parseDraft(JSON.stringify(make()),{...source,titleAlignment:'right'}).titleAlignment,'right');
    assert.throws(()=>parseDraft(JSON.stringify(v2),{...source,alignmentWritable:false}));
});
test('admin logo dimensions are portable, bounded and respect read-only fields',()=>{
    const v3={...make(),version:3,titleAlignment:'left',adminLogoSize:{width:'88',height:'41'}};
    assert.deepEqual(parseDraft(JSON.stringify(v3),source).adminLogoSize,v3.adminLogoSize);
    for (const size of ['', '0', '89', '088', '1e1', '2.0', ' 8', '8\n', 8, null]) {
        assert.throws(()=>parseDraft(JSON.stringify({...v3,adminLogoSize:{width:size,height:'41'}}),source));
    }
    assert.throws(()=>parseDraft(JSON.stringify({...v3,adminLogoSize:{width:'88',height:'42'}}),source));
    assert.throws(()=>parseDraft(JSON.stringify({...v3,adminLogoSize:{width:'88',height:'41',src:'x'}}),source));
    assert.throws(()=>parseDraft(JSON.stringify(v3),{...source,adminLogoSize:{...source.adminLogoSize,
        width:{...source.adminLogoSize.width,writable:false}}}));
    for (const legacy of [make(),{...make(),version:2,titleAlignment:'left'}]) {
        assert.deepEqual(parseDraft(JSON.stringify(legacy),source).adminLogoSize,{width:'64',height:'32'});
    }
});
test('input validation accepts only allowed colors and bounded titles',()=>{
    assert.ok(validColor('')); assert.ok(validColor('#aAb')); assert.ok(validColor('#123456')); assert.ok(!validColor('red'));
    assert.ok(validTitle('💡'.repeat(120))); assert.ok(!validTitle('💡'.repeat(121))); assert.ok(!validTitle('a\nb'));
});


test('Prototype Array.from override does not change Unicode draft validation or imports',()=>{
    const original = Array.from;
    const legacy = runInNewContext(readFileSync(new URL('../Fixture/prototype-array-from.js', import.meta.url), 'utf8') + '\nArray.from;');
    try {
        Array.from = legacy;
        assert.equal(Array.from(new Set([1, 2])).length, 0);
        assert.ok(validTitle('💡'.repeat(120)));
        assert.ok(!validTitle('💡'.repeat(121)));
        assert.ok(!validTitle('a\nb'));
        const title = '💡'.repeat(120);
        assert.equal(parseDraft(JSON.stringify({...make(),title}),source).title,title);
        assert.throws(()=>parseDraft(JSON.stringify({...make(),title:'💡'.repeat(121)}),source));
        assert.equal(Array.from, legacy);
    } finally { Array.from = original; }
});
