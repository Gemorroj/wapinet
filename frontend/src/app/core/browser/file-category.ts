export interface FileCategoryInfo {
    readonly key: string;
    readonly label: string;
    readonly badgeLabel: string;
}

export const FILE_CATEGORIES = [
    { key: 'image', label: 'Изображения', badgeLabel: 'Изображение' },
    { key: 'video', label: 'Видео', badgeLabel: 'Видео' },
    { key: 'audio', label: 'Аудио', badgeLabel: 'Аудио' },
    { key: 'text', label: 'Текст', badgeLabel: 'Текст' },
    { key: 'office', label: 'Документы', badgeLabel: 'Офис' },
    { key: 'archive', label: 'Архивы', badgeLabel: 'Архив' },
    { key: 'android', label: 'Android', badgeLabel: 'Android' },
    { key: 'windows', label: 'Windows', badgeLabel: 'Windows' },
    { key: 'playlist', label: 'Плейлисты', badgeLabel: 'Плейлист' },
    { key: 'torrent', label: 'Торренты', badgeLabel: 'Торрент' },
    { key: 'other', label: 'Другое', badgeLabel: 'Другое' },
] as const satisfies readonly FileCategoryInfo[];

export type FileCategoryKey = (typeof FILE_CATEGORIES)[number]['key'];

const CATEGORY_LABELS: Record<string, string> = Object.fromEntries(FILE_CATEGORIES.map((category) => [category.key, category.badgeLabel]));

export function fileCategoryLabel(category: string): string {
    return CATEGORY_LABELS[category] ?? category;
}
