// Intégrations autorisées (widget « embed ») : miroir exact de app/Builder/Embeds.php.
// L'adresse collée est reconnue puis réécrite en adresse d'intégration officielle du service.

export const EMBED_PROVIDERS = [
    'Google Agenda', 'Google Forms', 'Google Docs, Sheets, Slides', 'Google Drive', 'Calameo', 'Canva',
    'Spotify', 'SoundCloud', 'Mixcloud', 'TikTok', 'Instagram', 'Facebook', 'Dailymotion', 'Typeform', 'PDF',
];

/** Même encodage que rawurlencode() de PHP. */
const enc = (s) => encodeURIComponent(s).replace(/[!'()*]/g, (c) => `%${c.charCodeAt(0).toString(16).toUpperCase()}`);

const make = (provider, src, height, ratio = null, max = null) => ({ provider, src, height, ratio, max });

export function resolveEmbed(raw) {
    const url = String(raw ?? '').trim();
    if (url === '' || url.length > 2000) return null;
    let m;
    if (/^https:\/\/calendar\.google\.com\/calendar\/(?:u\/\d+\/)?embed\?[^\s"<>]+$/.test(url)) return make('google-calendar', url, 600);
    if ((m = url.match(/^https:\/\/docs\.google\.com\/forms\/d\/e\/([A-Za-z0-9_-]+)\//))) return make('google-forms', `https://docs.google.com/forms/d/e/${m[1]}/viewform?embedded=true`, 900);
    if ((m = url.match(/^https:\/\/docs\.google\.com\/(document|spreadsheets|presentation)\/d\/(e\/)?([A-Za-z0-9_-]+)/))) {
        const base = `https://docs.google.com/${m[1]}/d/${m[2] ?? ''}${m[3]}`;
        if (!m[2]) return make('google-docs', `${base}/preview`, m[1] === 'presentation' ? 480 : 800, m[1] === 'presentation' ? '16:9' : null);
        if (m[1] === 'document') return make('google-docs', `${base}/pub?embedded=true`, 800);
        if (m[1] === 'spreadsheets') return make('google-docs', `${base}/pubhtml?widget=true&headers=false`, 600);
        return make('google-docs', `${base}/embed?start=false&loop=false`, 480, '16:9');
    }
    if ((m = url.match(/^https:\/\/drive\.google\.com\/file\/d\/([A-Za-z0-9_-]+)/))) return make('google-drive', `https://drive.google.com/file/d/${m[1]}/preview`, 640);
    if ((m = url.match(/^https:\/\/(?:www\.|[a-z]{2}\.)?calameo\.com\/(?:read|books)\/([A-Za-z0-9]+)/))) return make('calameo', `https://v.calameo.com/?bkcode=${m[1]}&mode=viewer`, 600);
    if ((m = url.match(/^https:\/\/(?:www\.)?canva\.com\/design\/([A-Za-z0-9_-]+)\/([A-Za-z0-9_-]+)\/view/))) return make('canva', `https://www.canva.com/design/${m[1]}/${m[2]}/view?embed`, 480, '16:9');
    if ((m = url.match(/^https:\/\/open\.spotify\.com\/(?:intl-[a-z-]+\/)?(track|album|playlist|episode|show|artist)\/([A-Za-z0-9]+)/))) {
        return make('spotify', `https://open.spotify.com/embed/${m[1]}/${m[2]}`, ['track', 'episode'].includes(m[1]) ? 152 : 352);
    }
    if ((m = url.match(/^https:\/\/(?:www\.|m\.)?soundcloud\.com\/([A-Za-z0-9_-]+(?:\/[A-Za-z0-9_-]+){0,2})\/?(?:\?.*)?$/))) {
        return make('soundcloud', `https://w.soundcloud.com/player/?url=${enc(`https://soundcloud.com/${m[1]}`)}&visual=false&show_comments=false`, m[1].includes('/sets/') ? 450 : 166);
    }
    if ((m = url.match(/^https:\/\/(?:www\.)?mixcloud\.com\/([A-Za-z0-9_-]+\/[A-Za-z0-9_-]+)\/?/))) return make('mixcloud', `https://player-widget.mixcloud.com/widget/iframe/?hide_cover=1&feed=${enc(`/${m[1]}/`)}`, 120);
    if ((m = url.match(/^https:\/\/(?:www\.)?tiktok\.com\/@[A-Za-z0-9._-]+\/video\/(\d{5,25})/))) return make('tiktok', `https://www.tiktok.com/embed/v2/${m[1]}`, 740, null, 340);
    if ((m = url.match(/^https:\/\/(?:www\.)?instagram\.com\/(p|reel|tv)\/([A-Za-z0-9_-]+)/))) return make('instagram', `https://www.instagram.com/${m[1]}/${m[2]}/embed`, 720, null, 540);
    if (/^https:\/\/(?:www\.|m\.|web\.)?facebook\.com\/[^\s"<>]+$/.test(url)) {
        const href = enc(url.replace(/^https:\/\/(?:m\.|web\.)?facebook\.com\//, 'https://www.facebook.com/'));
        if (/\/videos\/|\/watch|\/reel\//.test(url)) return make('facebook', `https://www.facebook.com/plugins/video.php?href=${href}&show_text=false`, 400, '16:9');
        if (/\/posts\/|\/permalink|\/photo|story_fbid=/.test(url)) return make('facebook', `https://www.facebook.com/plugins/post.php?href=${href}&show_text=true`, 620, null, 500);
        return make('facebook', `https://www.facebook.com/plugins/page.php?href=${href}&tabs=timeline&width=500&height=620`, 620, null, 500);
    }
    if ((m = url.match(/^https:\/\/(?:www\.)?(?:dailymotion\.com\/video|dai\.ly)\/([A-Za-z0-9]+)/))) return make('dailymotion', `https://www.dailymotion.com/embed/video/${m[1]}`, 400, '16:9');
    if ((m = url.match(/^https:\/\/[A-Za-z0-9-]+\.typeform\.com\/to\/([A-Za-z0-9]+)/))) return make('typeform', `https://form.typeform.com/to/${m[1]}`, 600);
    if (/^(?:https?:\/\/[^\s"<>?#]+|\/storage\/[A-Za-z0-9/._-]+)\.pdf(?:[?#][^\s"<>]*)?$/i.test(url)) return make('pdf', url, 800);
    return null;
}
