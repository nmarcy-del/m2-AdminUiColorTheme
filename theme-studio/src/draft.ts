// Portable settings only. No URLs, files, credentials, HTML, or server-side writes.
export const logoAxes = ['width', 'height'] as const;
type LogoAxis = typeof logoAxes[number];
type LogoSizeField = { path: string; value: string; writable: boolean; max: number };
export type LogoSizeFields = Record<LogoAxis, LogoSizeField>;
export type Draft = { preset: string; title: string; titleAlignment: string; adminLogoSize: Record<LogoAxis, string>; colors: Record<string, string> };
export type DraftField = { token: string; value: string; writable: boolean };
export type DraftSource = { preset: string; title: string; presetWritable: boolean; titleWritable: boolean; titleAlignment: string; alignmentWritable: boolean;
    presets: {value: string}[]; fields: DraftField[]; adminLogoSize: LogoSizeFields };
const hex = /^#(?:[0-9a-f]{3}|[0-9a-f]{6})$/i;
export function validColor(value: string): boolean { return value === '' || hex.test(value); }
export function validTitle(value: string): boolean {
    return [...value.trim()].length <= 120 && !/[\u0000-\u001f\u007f-\u009f]/.test(value);
}
export function validLogoSize(value: unknown, max: number): value is string {
    if (typeof value !== 'string') return false;
    const pixels = Number(value);
    return String(pixels) === value && Number.isInteger(pixels) && pixels >= 1 && pixels <= max;
}
export function draftOf(source: DraftSource): Draft {
    return {preset: source.preset, title: source.title, titleAlignment: source.titleAlignment,
        adminLogoSize: {width: source.adminLogoSize.width.value, height: source.adminLogoSize.height.value},
        colors: Object.fromEntries(source.fields.map(f=>[f.token, f.value]))};
}
export function serialize(draft: Draft): string { return JSON.stringify({version: 3, ...draft}, null, 2); }
function object(value: unknown): value is Record<string, unknown> {
    return value !== null && typeof value === 'object' && !Array.isArray(value);
}
export function parseDraft(text: string, source: DraftSource): Draft {
    if (text.length > 65536) throw new Error('Invalid theme file');
    const raw: unknown = JSON.parse(text);
    if (!object(raw)) throw new Error('Invalid theme file');
    const keys = Object.keys(raw).sort().join(',');
    if (!((raw.version === 1 && keys === 'colors,preset,title,version') ||
        (raw.version === 2 && keys === 'colors,preset,title,titleAlignment,version') ||
        (raw.version === 3 && keys === 'adminLogoSize,colors,preset,title,titleAlignment,version')) ||
        (raw.version !== 1 && (typeof raw.titleAlignment !== 'string' || !['', 'left', 'center', 'right'].includes(raw.titleAlignment))) ||
        typeof raw.preset !== 'string' || !source.presets.some(p=>p.value === raw.preset) ||
        typeof raw.title !== 'string' || !validTitle(raw.title) || !object(raw.colors)) throw new Error('Invalid theme file');
    if ((!source.presetWritable && raw.preset !== source.preset) || (!source.titleWritable && raw.title !== source.title) ||
        (!source.alignmentWritable && raw.version !== 1 && raw.titleAlignment !== source.titleAlignment)) {
        throw new Error('Theme contains read-only settings');
    }
    const result = draftOf(source), fields = new Map(source.fields.map(f=>[f.token,f]));
    if (Object.keys(raw.colors).length !== fields.size) throw new Error('Incomplete theme colors');
    for (const [token, value] of Object.entries(raw.colors)) {
        const field = fields.get(token);
        if (!field || typeof value !== 'string' || !validColor(value)) throw new Error('Invalid theme colors');
        if (!field.writable && field.value !== value) throw new Error('Theme contains read-only settings');
        result.colors[token] = value;
    }
    result.preset = raw.preset; result.title = raw.title;
    if (typeof raw.titleAlignment === 'string') result.titleAlignment = raw.titleAlignment;
    if (raw.version === 3) {
        if (!object(raw.adminLogoSize) || Object.keys(raw.adminLogoSize).sort().join(',') !== 'height,width') {
            throw new Error('Invalid admin logo size');
        }
        for (const axis of logoAxes) {
            const input = raw.adminLogoSize[axis], field = source.adminLogoSize[axis];
            if (!validLogoSize(input, field.max)) throw new Error('Invalid admin logo size');
            if (!field.writable && input !== field.value) throw new Error('Theme contains read-only settings');
            result.adminLogoSize[axis] = input;
        }
    }
    return result;
}
export function changed(a: Draft, b: Draft): boolean { return JSON.stringify(a) !== JSON.stringify(b); }
