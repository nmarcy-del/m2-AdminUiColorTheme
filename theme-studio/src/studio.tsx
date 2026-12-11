import { Component, useEffect, useLayoutEffect, useRef, useState, type ReactNode } from 'react';
import { changed, draftOf, logoAxes, parseDraft, serialize, validColor, validLogoSize, validTitle, type Draft, type LogoSizeFields } from './draft';
import { createRoot, type Root } from 'react-dom/client';

type Colors = Record<string, string>;
type Mode = 'light' | 'dark';
type PresetGroup = {mode: Mode; family: string; accent: string};
type View = 'overview' | 'grids' | 'controls' | 'navigation' | 'dialogs' | 'login';
type Field = { token: string; path: string; label: string; value: string; writable: boolean; inherited: string };
type LogoKind = 'admin' | 'login';
type Logo = {name: string; mode: 'local' | 'invalid' | 'pending' | 'unavailable' | 'saved' | 'native' | 'default'; saved: boolean; canChoose: boolean; canDelete: boolean; deleted: boolean};
type Snapshot = {
    preset: string; presets: {value: string; label: string}[];
    presetWritable: boolean; maxBytes: number; maxDimension: number; bases: Record<string, Colors>; presetGroups: Record<string, PresetGroup>; logos: Record<LogoKind, Logo>; fields: Field[]; admin: Colors; login: Colors; title: string; titleWritable: boolean; titleAlignment: string; alignmentWritable: boolean;
    adminLogoSize: LogoSizeFields;
};
type Bridge = {
    snapshot(): Snapshot;
    subscribe(listener: () => void): () => void;
    write(path: string, value: string): void;
    setPreset(value: string): void;
    decorate(root: HTMLElement, view: View): void;
    translate(value: string): string;
    inline?: boolean; ready?(): void; failed?(): void; native?(): void; save?(): void;
    logoAction?(kind: LogoKind, action: 'choose' | 'clear' | 'delete' | 'restore'): void;
};

const hex = /^#(?:[\da-f]{3}|[\da-f]{6})$/i;
export function contrast(first: string, second: string): number | null {
    const luminance = (color: string) => {
        if (!hex.test(color)) return null;
        let digits = color.slice(1);
        if (digits.length === 3) digits = digits.replace(/./g, '$&$&');
        const rgb = digits.match(/../g)!.map(part => {
            const v = parseInt(part, 16) / 255;
            return v <= 0.04045 ? v / 12.92 : ((v + 0.055) / 1.055) ** 2.4;
        });
        return 0.2126 * rgb[0] + 0.7152 * rgb[1] + 0.0722 * rgb[2];
    };
    const a = luminance(first), b = luminance(second);
    return a === null || b === null ? null : (Math.max(a, b) + 0.05) / (Math.min(a, b) + 0.05);
}
const pairs = [
    ['content-text', 'page-background'], ['content-text', 'surface-background'],
    ['heading-text', 'page-background'], ['heading-text', 'surface-background'],
    ['muted-text', 'page-background'], ['muted-text', 'surface-background'], ['muted-text', 'surface-alternate-background'],
    ['link', 'page-background'], ['link', 'surface-background'], ['link', 'surface-alternate-background'],
    ['link-hover', 'surface-background'], ['menu-text', 'menu-background'],
    ['menu-active-text', 'menu-active-background'], ['content-text', 'surface-alternate-background'],
    ['heading-text', 'surface-alternate-background'], ['grid-text', 'grid-filter-background'], ['input-text', 'input-background'],
    ['button-text', 'button-background'], ['button-text', 'button-hover-background'],
    ['secondary-button-text', 'secondary-button-background'], ['grid-header-text', 'grid-header-background'],
    ...['row', 'alternate', 'hover', 'selected'].map(state => ['grid-text', `grid-${state}-background`]),
    ['dialog-text', 'dialog-background'], ['login-text', 'login-panel-background'],
    ['login-input-text', 'login-input-background'], ['login-button-text', 'login-button-background'],
    ['login-button-text', 'login-button-hover-background'], ['login-link', 'login-panel-background'],
    ['login-link-hover', 'login-panel-background'], ['login-footer-text', 'login-background']
];
const views: [View, string][] = [['overview', 'Dashboard'], ['grids', 'Data grids'], ['controls', 'Buttons and forms'],
    ['navigation', 'Navigation'], ['dialogs', 'Dialogs and modals'], ['login', 'Sign-in page']];
const tIdentity = (s: string) => s;
function Sample({kind, t = tIdentity}: {kind: View; t?: (s: string) => string}) {
    const box = (c: string, value: ReactNode) => <div className={c}>{value}</div>;
    const nav = <div className="mock-navigation"><div className="mock-menu"><img className="mock-admin-logo" alt={t('Admin logo')}/>
        {['Dashboard','Sales','Catalog','Stores','System'].map((s,i)=><div key={s} className={'mock-menu-item'+(i===1?' active':'')}>{t(s)}</div>)}</div>
        <div className="mock-submenu">{box('mock-heading',t('Sales'))}{['Orders','Invoices','Shipments'].map(s=><div className="mock-submenu-item" key={s}>{t(s)}</div>)}</div></div>;
    const grid = <><div className="mock-filters">{box('mock-input',t('Search by keyword'))}{box('mock-secondary',t('Filters'))}</div>
        <table className="mock-grid"><thead><tr>{['ID','Customer','Total','State'].map(s=><th key={s} scope="col">{t(s)}</th>)}</tr></thead>
            <tbody>{['Normal','Alternate','Hovered','Selected'].map((s,i)=><tr key={s} className={['','','is-hover','is-selected'][i]}><td>{1001+i}</td><td>{t('Customer')} {i+1}</td><td>125.00</td><td>{t(s)}</td></tr>)}</tbody></table>
        {box('mock-pagination','1–4 of 4  |  ‹ 1 ›')}</>;
    const actions = <div className="mock-actions">{box('mock-primary',t('Save'))}{box('mock-primary is-hover',t('Hover'))}{box('mock-secondary',t('Cancel'))}</div>;
    if(kind==='login') return <><div className="mock-login-panel"><img className="mock-login-logo" alt={t('Sign-in logo')}/>
        {box('mock-login-title',t('Sign in'))}{box('mock-login-label',t('Username'))}{box('mock-login-input','admin')}
        {box('mock-login-label',t('Password'))}{box('mock-login-input','••••••••')}{box('mock-login-primary',t('Sign in'))}
        {box('mock-login-link',t('Forgot your password?'))}</div>{box('mock-login-footer',t('Magento Administration'))}</>;
    if(kind==='navigation') return nav;
    if(kind==='grids') return grid;
    if(kind==='controls') return <>{box('mock-label',t('Product name'))}{box('mock-input',t('Sample product'))}{box('mock-label',t('Status'))}{box('mock-input',t('Enabled')+' ▾')}{box('mock-muted mock-alt',t('Optional field'))}{actions}</>;
    if(kind==='dialogs') return <div className="mock-overlay"><div className="mock-dialog">{box('mock-heading',t('Confirmation'))}{box('',t('Are you sure you want to continue?'))}{actions}</div></div>;
    return <div className="mock-overview">{nav}<div className="mock-main">{box('mock-page-title',t('Dashboard'))}<div className="mock-cards">
        {['Revenue','Orders'].map((s,i)=><div key={s} className="mock-surface">{box('mock-muted',t(s))}{box('mock-metric',i?'24':'1,250.00')}</div>)}</div>{box('mock-link',t('View report'))}<div className="mock-tabs">{['Bestsellers','Most Viewed Products','New Customers'].map((label,i)=><div key={label} className={'mock-tab'+(i===0?' active':'')}>{t(label)}</div>)}</div>{grid}{box('mock-footer',t('Magento Administration'))}</div></div>;
}
function Studio({bridge}: {bridge: Bridge}) {
    const [snapshot,setSnapshot] = useState(bridge.snapshot);
    const [view,setView] = useState<View>('overview');
    const [query,setQuery] = useState('');
    const [sample,setSample] = useState<HTMLElement | null>(null);
    const t = bridge.translate;
    useEffect(()=>bridge.subscribe(()=>setSnapshot(bridge.snapshot())),[bridge]);
    useLayoutEffect(()=>{ if(sample) bridge.decorate(sample,view); },[sample,view,snapshot,bridge]);
    const colors = {...snapshot.admin,...snapshot.login};
    const warnings = pairs.flatMap(([fg,bg])=>{
        const ratio = contrast(colors[fg] || '', colors[bg] || '');
        return ratio !== null && ratio < 4.5 ? [{fg,bg,ratio}] : [];
    });
    const tested = pairs.filter(([fg,bg])=>contrast(colors[fg] || '',colors[bg] || '') !== null).length;
    const search = query.trim().toLowerCase();
    const fields = snapshot.fields.filter(f => (view==='login') === f.token.startsWith('login-') && (!search || `${f.label} ${f.token}`.toLowerCase().includes(search)));
    return <div className="studio-layout">
        <section className="studio-fields" aria-label={t('Theme settings')}>
            <label className="studio-label">{t('Theme palette')}<select aria-label={t('Theme palette')} disabled={!snapshot.presetWritable} value={snapshot.preset} onChange={e=>bridge.setPreset(e.currentTarget.value)}>{snapshot.presets.filter(p=>p.value!=='legacy'||snapshot.preset==='legacy').map(p=><option key={p.value} value={p.value} hidden={p.value==='legacy'}>{p.label}</option>)}</select></label>
            <p className="studio-note">{t('Changes are copied to the Magento form. Save Config applies them. Sign-in colors inherit the palette unless overridden.')}</p>
            <label className="studio-label">{t('Search colors')}<input type="search" value={query} onChange={e=>setQuery(e.currentTarget.value)}/></label>
            {view==='login' && <label className="studio-label">{t('Sign-in title')}<input type="text" disabled={!snapshot.titleWritable} maxLength={120} value={snapshot.title} onChange={e=>bridge.write('ui_theme/login_branding/title',e.currentTarget.value)}/></label>}
            {view==='login' && <label className="studio-label">{t('Sign-in title alignment')}<select aria-label={t('Sign-in title alignment')} value={snapshot.titleAlignment} disabled={!snapshot.alignmentWritable} onChange={e=>bridge.write('ui_theme/login_branding/title_alignment',e.currentTarget.value)}>{[['','Native (left)'],['left','Left'],['center','Center'],['right','Right']].map(([value,label])=><option key={value} value={value}>{t(label)}</option>)}</select></label>}
            {view==='login' && <p className="studio-note">{t('Select or delete logos in the native configuration fields. The preview uses the current local selection.')}</p>}
            {fields.map(f=>{const effective=colors[f.token] || ''; return <div className="studio-field" key={f.path}>
                <label className="studio-label" htmlFor={'studio-'+f.token}>{f.label}</label>
                <div className="studio-field-row"><input type="color" aria-label={f.label+' '+t('picker')} disabled={!f.writable} value={hex.test(effective)?(effective.length===4?effective.replace(/[\da-f]/gi,'$&$&'):effective):'#808080'} onChange={e=>bridge.write(f.path,e.currentTarget.value)}/>
                    <input id={'studio-'+f.token} type="text" maxLength={7} disabled={!f.writable} value={f.value} placeholder={f.inherited || t('Native')} aria-invalid={f.value!==''&&!hex.test(f.value)} onChange={e=>bridge.write(f.path,e.currentTarget.value)}/>
                    <button type="button" className="preview-button" disabled={!f.writable || f.value===''} onClick={()=>bridge.write(f.path,'')}>{t('Inherit')}</button></div>
            </div>})}
        </section>
        <section className="studio-preview" aria-label={t('Live preview')}>
            <div className="studio-tabs" role="group" aria-label={t('Preview view')}>{views.map(([v,label])=><button type="button" key={v} className="preview-button" aria-pressed={view===v} onClick={()=>setView(v)}>{t(label)}</button>)}</div>
            <div ref={setSample} className={'mock '+(view==='login'?'login-sample':'admin-sample')}><Sample kind={view} t={t}/></div>
            <section className="studio-contrast" aria-live="polite"><strong>{t('Contrast check (4.5:1)')}</strong><p>{tested} / {pairs.length} {t('role pairs with explicit colors')}. {warnings.length} {t('below target')}.</p>
                {warnings.length>0 && <ul>{warnings.map(w=><li key={w.fg+'/'+w.bg}>{w.fg} / {w.bg}: {w.ratio.toFixed(2)}:1</li>)}</ul>}
                <p className="studio-note">{t('Illustrative role checks only. Native colors and actual Magento component states are not certified.')}</p></section>
        </section>
    </div>;
}
const categories = [
    ['palettes', 'Palettes'], ['appearance', 'Appearance'], ['navigation', 'Navigation'],
    ['controls', 'Buttons and forms'], ['grids', 'Data grids'], ['dialogs', 'Dialogs'],
    ['login_branding', 'Sign-in page'], ['branding', 'Branding']
] as const;
type Category = typeof categories[number][0];
const categoryViews: Record<Category, View> = {palettes:'overview', appearance:'overview', navigation:'navigation',
    controls:'controls', grids:'grids', dialogs:'dialogs', login_branding:'login', branding:'overview'};
const groupOf = (snapshot: Snapshot): PresetGroup => snapshot.presetGroups[snapshot.preset] || {mode:'light',family:'Core Light',accent:'Default'};
const asColor = (value: string | undefined, fallback: string) => value && hex.test(value) ? value : fallback;
function PaletteCard({preset, base, selected, disabled, choose}: {preset: {value:string;label:string}; base:Colors;
    selected:boolean; disabled:boolean; choose:()=>void}) {
    const page=asColor(base['page-background'],'#f5f5f5'), surface=asColor(base['surface-background'],'#fff'),
        ink=asColor(base['content-text'],'#303030'), accent=asColor(base['button-background'],'#eb5202'),
        menu=asColor(base['menu-background'],'#41362f'), menuActive=asColor(base['menu-active-background'],'#4a4542'),
        menuText=asColor(base['menu-text'],'#fff'), menuActiveText=asColor(base['menu-active-text'],'#fff');
    return <button type="button" className="studio-palette" aria-pressed={selected} disabled={disabled} onClick={choose}>
        <svg viewBox="0 0 160 82" aria-hidden="true" focusable="false">
            <rect width="160" height="82" rx="5" fill={page}/><rect width="30" height="82" rx="4" fill={menu}/>
            <rect x="0" y="24" width="30" height="14" fill={menuActive}/>
            {[12,28,44,60].map((y,i)=><rect key={y} x="7" y={y} width="16" height="5" rx="1" fill={i===1?menuActiveText:menuText}/>)}
            <rect x="38" y="10" width="50" height="6" rx="2" fill={ink}/><rect x="116" y="8" width="35" height="11" rx="2" fill={accent}/>
            {[27,43,59].map(y=><g key={y}><rect x="38" y={y} width="113" height="12" rx="2" fill={surface}/><rect x="44" y={y+4} width="29" height="4" rx="1" fill={ink}/><rect x="120" y={y+4} width="20" height="4" rx="1" fill={accent}/></g>)}
        </svg><span>{preset.label}</span><span className="studio-swatches" aria-hidden="true">{[page,surface,menu,ink,accent].map((c,i)=><svg key={i} viewBox="0 0 16 16"><rect x="1" y="1" width="14" height="14" rx="3" fill={c} stroke="#657080"/></svg>)}</span>
    </button>;
}
function LiveSample({bridge,snapshot,view}: {bridge:Bridge;snapshot:Snapshot;view:View}) {
    const [sample,setSample]=useState<HTMLElement|null>(null);
    useLayoutEffect(()=>{if(sample) bridge.decorate(sample,view);},[sample,view,snapshot,bridge]);
    return <div ref={setSample} className={'mock '+(view==='login'?'login-sample':'admin-sample')}><Sample kind={view} t={bridge.translate}/></div>;
}
function LogoCard({kind,snapshot,bridge,onSizeChange}: {kind:LogoKind;snapshot:Snapshot;bridge:Bridge;onSizeChange?:(path:string,value:string)=>void}) {
    const [sample,setSample]=useState<HTMLElement|null>(null), logo=snapshot.logos[kind], t=bridge.translate;
    useLayoutEffect(()=>{if(sample) bridge.decorate(sample,kind==='login'?'login':'overview');},[sample,snapshot,kind,bridge]);
    return <section className="studio-logo-card"><h3>{t(kind==='login'?'Sign-in logo':'Admin logo')}</h3>
        <div ref={setSample} className="studio-logo-sample"><img className={kind==='login'?'mock-login-logo':'mock-admin-logo'} alt={t(kind==='login'?'Sign-in logo':'Admin logo')}/></div>
        <p className="studio-note">{kind==='login'?'240 × 120 px · ':''}PNG / JPEG · {snapshot.maxBytes / (1024 * 1024)} MiB · {snapshot.maxDimension} × {snapshot.maxDimension} px</p>
        <p role="status" className={logo.mode==='invalid'?'studio-error':'studio-note'}>{logo.mode==='invalid'?t('Invalid image. Choose a valid PNG or JPEG.'):logo.mode==='pending'?t('Preparing logo preview…'):logo.mode==='unavailable'?t('Preview unavailable. The server will validate the selected image on save.'):logo.name||t(logo.deleted?(logo.mode==='default'?'Will use default Del001 logo':'Will use native logo'):logo.saved?'Saved custom logo':logo.mode==='default'?'Default Del001 logo':'Native logo')}</p>
        <div className="studio-actions"><button type="button" disabled={!logo.canChoose} onClick={()=>bridge.logoAction?.(kind,'choose')}>{t('Choose image')}</button>
        {logo.name&&<button type="button" onClick={()=>bridge.logoAction?.(kind,'clear')}>{t('Clear selection')}</button>}
        {logo.saved&&logo.canDelete&&<button type="button" onClick={()=>bridge.logoAction?.(kind,logo.deleted?'restore':'delete')}>{t(logo.deleted?'Keep saved logo':'Reset logo to default')}</button>}</div>
        {kind==='admin'&&logoAxes.map(axis=>{
            const field=snapshot.adminLogoSize[axis];
            return <label className="studio-label" key={axis}>
                {t(axis==='width'?'Maximum width (px)':'Maximum height (px)')}
                <input type="text" inputMode="numeric" disabled={!field.writable} value={field.value}
                    aria-invalid={!validLogoSize(field.value,field.max)}
                    onChange={event=>onSizeChange?.(field.path,event.currentTarget.value)}/>
                <span className="studio-note">1–{field.max} px</span>
            </label>;
        })}
    </section>;
}
function InlineStudio({bridge}:{bridge:Bridge}) {
    const [snapshot,setSnapshot]=useState(bridge.snapshot), [category,setCategory]=useState<Category>('palettes'),
        [view,setView]=useState<View>('overview'), [mode,setMode]=useState<Mode>(()=>groupOf(bridge.snapshot()).mode),
        [query,setQuery]=useState(''), [history,setHistory]=useState({undo:0,redo:0}), [notice,setNotice]=useState(''),
        [expanded,setExpanded]=useState(false);
    const past=useRef<Draft[]>([]), future=useRef<Draft[]>([]), original=useRef(draftOf(snapshot)),
        file=useRef<HTMLInputElement>(null), full=useRef<HTMLDialogElement>(null), expandButton=useRef<HTMLButtonElement>(null), t=bridge.translate;
    useEffect(()=>{const unsubscribe=bridge.subscribe(()=>setSnapshot(bridge.snapshot())); bridge.ready?.(); return unsubscribe;},[bridge]);
    useEffect(()=>{setMode(groupOf(snapshot).mode);},[snapshot.preset]);
    useEffect(()=>{if(expanded&&full.current&&!full.current.open) full.current.showModal();},[expanded]);
    const record=()=>setHistory({undo:past.current.length,redo:future.current.length});
    function edit(action:()=>void) {
        const before=draftOf(bridge.snapshot()); action();
        if(changed(before,draftOf(bridge.snapshot()))) {past.current=[...past.current.slice(-49),before];future.current=[];record();}
    }
    function apply(draft:Draft) {
        const current=bridge.snapshot();
        if(current.presetWritable&&current.preset!==draft.preset) bridge.setPreset(draft.preset);
        if(current.titleWritable&&current.title!==draft.title) bridge.write('ui_theme/login_branding/title',draft.title);
        if(current.alignmentWritable&&current.titleAlignment!==draft.titleAlignment) bridge.write('ui_theme/login_branding/title_alignment',draft.titleAlignment);
        for (const axis of logoAxes) {
            const field=current.adminLogoSize[axis];
            if(field.writable&&field.value!==draft.adminLogoSize[axis]) bridge.write(field.path,draft.adminLogoSize[axis]);
        }
        current.fields.forEach(f=>{if(f.writable&&Object.prototype.hasOwnProperty.call(draft.colors,f.token)&&f.value!==draft.colors[f.token]) bridge.write(f.path,draft.colors[f.token]);});
    }
    function step(undo:boolean) {
        const from=undo?past.current:future.current,to=undo?future.current:past.current, next=from.pop();
        if(next){to.push(draftOf(bridge.snapshot()));apply(next);record();}
    }
    function changeCategory(next:Category) {setCategory(next);setView(categoryViews[next]);setQuery('');}
    function exportTheme() {
        const current=draftOf(bridge.snapshot());
        if(!validTitle(current.title)||Object.values(current.colors).some(v=>!validColor(v))||invalidLogoSize){setNotice(t('Correct invalid fields before exporting.'));return;}
        const url=URL.createObjectURL(new Blob([serialize(current)],{type:'application/json'})), a=document.createElement('a');
        a.href=url;a.download='del001-theme.json';a.click();window.setTimeout(()=>URL.revokeObjectURL(url),1000);
    }
    async function importTheme(selected:File|undefined) {
        if(!selected)return;
        try {if(selected.size>65536)throw new Error('Invalid theme file');
            const draft=parseDraft(await selected.text(),bridge.snapshot());edit(()=>apply(draft));setNotice(t('Theme imported. Review the preview before saving.'));
        } catch {setNotice(t('Theme import rejected. Use a complete, valid exported theme file.'));}
        finally {if(file.current)file.current.value='';}
    }
    const invalidLogoSize=logoAxes.some(axis=>!validLogoSize(snapshot.adminLogoSize[axis].value,snapshot.adminLogoSize[axis].max)),
        draft=draftOf(snapshot), modified=changed(original.current,draft)||Object.values(snapshot.logos).some(l=>l.name||l.deleted),
        invalid=!validTitle(snapshot.title)||snapshot.fields.some(f=>!validColor(f.value))||invalidLogoSize||Object.values(snapshot.logos).some(l=>l.mode==='invalid'),
        pending=Object.values(snapshot.logos).some(l=>l.mode==='pending'),
        colors={...snapshot.admin,...snapshot.login}, warnings=pairs.flatMap(([fg,bg])=>{const ratio=contrast(colors[fg]||'',colors[bg]||'');return ratio!==null&&ratio<4.5?[{fg,bg,ratio}]:[];}),
        tested=pairs.filter(([fg,bg])=>contrast(colors[fg]||'',colors[bg]||'')!==null).length,
        search=query.trim().toLowerCase(), fields=snapshot.fields.filter(f=>search?`${f.label} ${f.token}`.toLowerCase().includes(search):
            category==='appearance'?['appearance','admin_branding'].includes(f.path.split('/')[1]):f.path.split('/')[1]===category),
        visiblePresets=snapshot.presets.filter(p=>snapshot.presetGroups[p.value]?.mode===mode),
        // Magento Prototype.js replaces Array.from with an array-like-only implementation.
        familyGroups=[...new Set(visiblePresets.map(p=>snapshot.presetGroups[p.value].family))],
        activeFamily=groupOf(snapshot).family,
        variants=visiblePresets.filter(p=>snapshot.presetGroups[p.value].family===activeFamily);
    function chooseFamily(family:string) {
        const choices=visiblePresets.filter(p=>snapshot.presetGroups[p.value].family===family);
        const currentAccent=groupOf(snapshot).accent;
        const choice=choices.find(p=>snapshot.presetGroups[p.value].accent===currentAccent)||choices.find(p=>snapshot.presetGroups[p.value].accent==='Default')||choices.find(p=>snapshot.presetGroups[p.value].accent==='Blue')||choices[0];
        if(choice&&family!==activeFamily)edit(()=>bridge.setPreset(choice.value));
        else if(choice&&snapshot.preset==='legacy')edit(()=>bridge.setPreset(choice.value));
    }
    return <div className="studio-app">
        <header className="studio-toolbar"><div><p className="studio-eyebrow">DEL001 / ADMIN UI COLOR SWAP</p><h1 tabIndex={-1}>{t('Theme Studio')}</h1><p>{t('Design your Magento administration')}</p></div>
            <div className="studio-toolbar-actions"><span role="status" className="studio-dirty">{t(modified?'Unsaved changes':'Saved configuration')}</span>
            <button type="button" disabled={!history.undo} onClick={()=>step(true)}>{t('Undo')}</button><button type="button" disabled={!history.redo} onClick={()=>step(false)}>{t('Redo')}</button>
            <button type="button" onClick={()=>bridge.native?.()}>{t('Classic settings')}</button><button type="button" className="studio-primary" disabled={invalid||pending} onClick={()=>bridge.save?.()}>{t('Save configuration')}</button></div>
        </header>
        <nav className="studio-nav" aria-label={t('Settings sections')}>{categories.map(([key,label])=><button type="button" key={key} aria-pressed={category===key} onClick={()=>changeCategory(key)}>{t(label)}</button>)}</nav>
        <div className="studio-tools"><label className="studio-search">{t('Search all colors')}<input type="search" value={query} onChange={e=>setQuery(e.currentTarget.value)} placeholder={t('Find a color or component')}/></label>
            <div className="studio-actions"><input ref={file} type="file" hidden accept=".json,application/json" onChange={e=>void importTheme(e.currentTarget.files?.[0])}/><button type="button" onClick={()=>file.current?.click()}>{t('Import JSON')}</button><button type="button" onClick={exportTheme}>{t('Export JSON')}</button></div></div>
        <p className="studio-note studio-import-note">{t('Import, export and history include admin logo dimensions. Logo files are excluded.')}</p>
        {notice&&<p className="studio-notice" role="status">{notice}</p>}{invalid&&<p className="studio-error" role="alert">{t('Correct invalid colors, title or logo settings before saving.')}</p>}
        <div className="studio-workspace">
            <section className="studio-editor" aria-label={t('Theme settings')}>
                {category==='palettes'&&!search&&<><div className="studio-section-heading"><h2>{t('Choose a palette')}</h2><p>{t('Choose light or dark, a theme, then an environment accent. The navigation uses two shades of the accent; explicit overrides are kept.')}</p></div>
                    <div className="studio-mode" role="group" aria-label={t('Theme mode')}>{(['light','dark'] as const).map(m=><button type="button" key={m} aria-pressed={mode===m} onClick={()=>setMode(m)}>{t(m==='light'?'Light themes':'Dark themes')}</button>)}</div>
                    <h3>{t('Theme family')}</h3>
                    <div className="studio-gallery">{familyGroups.map(f=>{const choices=visiblePresets.filter(p=>snapshot.presetGroups[p.value].family===f), representative=choices.find(p=>p.value===snapshot.preset)||choices.find(p=>snapshot.presetGroups[p.value].accent==='Default')||choices.find(p=>snapshot.presetGroups[p.value].accent==='Blue')||choices[0];return <PaletteCard key={f} preset={{value:representative.value,label:t(f)}} base={snapshot.bases[representative.value]||{}} selected={f===activeFamily&&snapshot.preset!=='legacy'} disabled={!snapshot.presetWritable} choose={()=>chooseFamily(f)}/>;})}</div>
                    {variants.length>0&&snapshot.preset!=='legacy'&&snapshot.preset!=='native'&&<><h3>{t('Accent color')}</h3><div className="studio-accents" role="group" aria-label={t('Accent color')}>{variants.map(p=><button type="button" key={p.value} aria-pressed={p.value===snapshot.preset} disabled={!snapshot.presetWritable} onClick={()=>edit(()=>bridge.setPreset(p.value))}><svg viewBox="0 0 20 20" aria-hidden="true"><circle cx="10" cy="10" r="8" fill={asColor(snapshot.bases[p.value]?.['menu-background'],'#eb5202')}/></svg>{t(snapshot.presetGroups[p.value].accent)}</button>)}</div></>}
                    {snapshot.preset==='legacy'&&<p className="studio-note">{t('Your existing configuration is preserved until you select a theme.')}</p>}
                    <div className="studio-summary"><strong>{snapshot.presets.find(p=>p.value===snapshot.preset)?.label||snapshot.preset}</strong><p>{snapshot.fields.filter(f=>f.value!=='').length} {t('explicit color overrides')}</p><button type="button" onClick={()=>edit(()=>snapshot.fields.filter(f=>f.writable&&f.value!=='').forEach(f=>bridge.write(f.path,'')))} disabled={!snapshot.fields.some(f=>f.writable&&f.value!=='')}>{t('Clear all color overrides')}</button></div>
                    <p className="studio-note">{t('Blank admin and sign-in colors inherit the selected theme. Explicit overrides remain independent.')}</p></>}
                {category==='branding'&&!search&&<><div className="studio-section-heading"><h2>{t('Branding')}</h2><p>{t('Manage the two logos independently.')}</p></div>{(['admin','login'] as const).map(k=><LogoCard key={k} kind={k} bridge={bridge} snapshot={snapshot} onSizeChange={(path,value)=>edit(()=>bridge.write(path,value))}/>)}</>}
                {category==='login_branding'&&!search&&<><div className="studio-section-heading"><h2>{t('Sign-in page')}</h2><p>{t('Independent branding and optional color overrides for authentication.')}</p></div>
                    <label className="studio-label">{t('Sign-in title')}<input type="text" disabled={!snapshot.titleWritable} maxLength={120} value={snapshot.title} aria-invalid={!validTitle(snapshot.title)} onChange={e=>edit(()=>bridge.write('ui_theme/login_branding/title',e.currentTarget.value))}/></label><label className="studio-label">{t('Sign-in title alignment')}<select aria-label={t('Sign-in title alignment')} value={snapshot.titleAlignment} disabled={!snapshot.alignmentWritable} onChange={e=>edit(()=>bridge.write('ui_theme/login_branding/title_alignment',e.currentTarget.value))}>{[['','Native (left)'],['left','Left'],['center','Center'],['right','Right']].map(([value,label])=><option key={value} value={value}>{t(label)}</option>)}</select></label><LogoCard kind="login" bridge={bridge} snapshot={snapshot}/></>}
                {(search||!['palettes','branding'].includes(category))&&<><div className="studio-section-heading"><h2>{search?t('Search results'):t('Colors')}</h2><p>{fields.length} {t('settings')}</p></div>
                    {!fields.length&&<p>{t('No matching colors.')}</p>}
                    {fields.map(f=>{const effective=colors[f.token]||'';return <div className="studio-color" key={f.path}><div><label htmlFor={'studio-inline-'+f.token}>{f.label}</label><small>{f.value?t('Override'):t('Inherited')} · {f.token}</small></div>
                        <input type="color" aria-label={f.label+' '+t('picker')} disabled={!f.writable} value={hex.test(effective)?(effective.length===4?effective.replace(/[\da-f]/gi,'$&$&'):effective):'#808080'} onChange={e=>edit(()=>bridge.write(f.path,e.currentTarget.value))}/>
                        <input id={'studio-inline-'+f.token} type="text" maxLength={7} disabled={!f.writable} value={f.value} placeholder={f.inherited||t('Native')} aria-invalid={!validColor(f.value)} onChange={e=>edit(()=>bridge.write(f.path,e.currentTarget.value))}/>
                        <button type="button" aria-label={t('Inherit')+' '+f.label} disabled={!f.writable||f.value===''} onClick={()=>edit(()=>bridge.write(f.path,''))}>{t('Inherit')}</button></div>;})}</>}
            </section>
            <aside className="studio-live" aria-label={t('Live preview')}><div className="studio-live-head"><div><h2>{t('Live preview')}</h2><p>{t('Illustrative preview · unsaved settings')}</p></div><button type="button" ref={expandButton} onClick={()=>setExpanded(true)}>{t('Full preview')}</button></div>
                <div className="studio-view-tabs" role="group" aria-label={t('Preview view')}>{views.map(([v,label])=><button type="button" key={v} aria-pressed={view===v} onClick={()=>setView(v)}>{t(label)}</button>)}</div>
                <LiveSample bridge={bridge} snapshot={snapshot} view={view}/>
                <details className="studio-contrast" open={warnings.length>0}><summary><strong>{t('Contrast check')} · {warnings.length} {t('below target')}</strong></summary><p>{tested} / {pairs.length} {t('role pairs checked at 4.5:1')}</p><ul>{warnings.map(w=><li key={w.fg+'/'+w.bg}>{w.fg} / {w.bg}: {w.ratio.toFixed(2)}:1</li>)}</ul><p className="studio-note">{t('Illustrative role checks only. Native and actual Magento states are not certified.')}</p></details>
            </aside>
        </div>
        {expanded&&<dialog ref={full} className="studio-expanded" aria-label={t('Full theme preview')} onClose={()=>{setExpanded(false);expandButton.current?.focus();}}><header className="studio-live-head"><strong>{t('Full theme preview')}</strong><button type="button" onClick={()=>full.current?.close()}>{t('Close preview')}</button></header><LiveSample bridge={bridge} snapshot={snapshot} view={view}/></dialog>}
    </div>;
}
class StudioBoundary extends Component<{bridge:Bridge; children:ReactNode},{failed:boolean}> {
    state={failed:false};
    static getDerivedStateFromError(){return {failed:true};}
    componentDidCatch(){this.props.bridge.failed?.();}
    render(){return this.state.failed?null:this.props.children;}
}
const roots = new WeakMap<HTMLElement,Root>();
export function mount(element: HTMLElement, bridge: Bridge): void {
    if (roots.has(element)) return;
    const root = createRoot(element); roots.set(element,root); root.render(bridge.inline?<StudioBoundary bridge={bridge}><InlineStudio bridge={bridge}/></StudioBoundary>:<Studio bridge={bridge}/>);
}
export function unmount(element: HTMLElement): void {
    roots.get(element)?.unmount(); roots.delete(element);
}
