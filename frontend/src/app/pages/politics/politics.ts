import { Component } from '@angular/core';

import { Breadcrumb, Breadcrumbs } from '../../shared/breadcrumbs/breadcrumbs';
import { LinkGrid, LinkGridItem } from '../../shared/link-grid/link-grid';

@Component({
    imports: [Breadcrumbs, LinkGrid],
    selector: 'app-politics',
    templateUrl: './politics.html',
})
export class Politics {
    protected readonly breadcrumbs: Breadcrumb[] = [{ label: 'Главная', link: '/' }, { label: 'Политика' }];
    protected readonly links: LinkGridItem[] = [
        {
            title: 'ПриZрак Новороссии',
            subtitle: 'Владимир Грубник — бывший хирург, к.м.н., диверсант-подпольщик.',
            links: [
                { label: 'Telegram', icon: 'telegram', href: 'https://t.me/s/ghost_of_novorossia' },
                { label: 'MAX', icon: 'max', href: 'https://max.ru/channel_ghost_of_novorossia' },
            ],
            avatarUrl: '/resources/politics/ghost_of_novorossia.png',
            avatarAlt: 'ПриZрак Новороссии',
        },
        {
            title: 'Colonelcassad',
            subtitle: 'Авторский канал Бориса Рожина — эксперта Центра военно-политической журналистики.',
            links: [
                { label: 'Telegram', icon: 'telegram', href: 'https://t.me/s/boris_rozhin' },
                { label: 'MAX', icon: 'max', href: 'https://max.ru/colonelcassad' },
            ],
            avatarUrl: '/resources/politics/boris_rozhin.png',
            avatarAlt: 'Colonelcassad',
        },
        {
            title: 'Кирилл Фёдоров / Война История Оружие',
            subtitle: 'Новости, политика, обзоры техники, архивные материалы и прямые трансляции.',
            links: [
                { label: 'Telegram', icon: 'telegram', href: 'https://t.me/s/warhistoryalconafter' },
                { label: 'MAX', icon: 'max', href: 'https://max.ru/warhistoryalconafter' },
            ],
            avatarUrl: '/resources/politics/warhistoryalconafter.png',
            avatarAlt: 'Кирилл Фёдоров',
        },
        {
            title: 'Рыбарь',
            subtitle: 'Вылавливаем интересную тему в море сырой информации.',
            links: [
                { label: 'Telegram', icon: 'telegram', href: 'https://t.me/s/rybar' },
                { label: 'MAX', icon: 'max', href: 'https://max.ru/Rybar' },
            ],
            avatarUrl: '/resources/politics/rybar.png',
            avatarAlt: 'Рыбарь',
        },
        {
            title: 'Два майора',
            subtitle: 'Освещение СВО, поддержка фронта, мировые новости, военная аналитика и юмор.',
            links: [
                { label: 'Telegram', icon: 'telegram', href: 'https://t.me/s/dva_majors' },
                { label: 'MAX', icon: 'max', href: 'https://max.ru/dva_majors' },
            ],
            avatarUrl: '/resources/politics/dva_majors.png',
            avatarAlt: 'Два майора',
        },
        {
            title: 'РОГОЗИН',
            subtitle: 'Сенатор, командир, начальник ЦСН «Барс-Сармат».',
            links: [
                { label: 'Telegram', icon: 'telegram', href: 'https://t.me/s/rogozin_do' },
                { label: 'MAX', icon: 'max', href: 'https://max.ru/rogozin_do' },
            ],
            avatarUrl: '/resources/politics/rogozin_do.png',
            avatarAlt: 'РОГОЗИН',
        },
        {
            title: 'Репортер Filatov',
            subtitle: 'Российский журналист, военный корреспондент.',
            links: [{ label: 'Telegram', icon: 'telegram', href: 'https://t.me/s/filatovcorr' }],
            avatarUrl: '/resources/politics/filatovcorr.png',
            avatarAlt: 'Репортер Filatov',
        },
        {
            title: 'РАМЗАЙ',
            subtitle: 'Авторский канал военного эксперта Владислава Шурыгина.',
            links: [
                { label: 'Telegram', icon: 'telegram', href: 'https://t.me/ramzayiegokomanda' },
                { label: 'MAX', icon: 'max', href: 'https://max.ru/ramzayiegokomanda' },
            ],
            avatarUrl: '/resources/politics/ramzayiegokomanda.png',
            avatarAlt: 'РАМЗАЙ',
        },
        {
            title: 'Захар Прилепин',
            subtitle: 'Официальный канал писателя, общественного и военного деятеля, подполковника Захара Прилепина.',
            links: [
                { label: 'Telegram', icon: 'telegram', href: 'https://t.me/zakharprilepin' },
                { label: 'MAX', icon: 'max', href: 'https://max.ru/prilepin_official' },
            ],
            avatarUrl: '/resources/politics/zakharprilepin.png',
            avatarAlt: 'Захар Прилепин',
        },
        {
            title: 'iMaxAI',
            subtitle: 'Про настоящее импортозамещение в IT от инсайдера.',
            links: [
                { label: 'Telegram', icon: 'telegram', href: 'https://t.me/imaxairu' },
                { label: 'MAX', icon: 'max', href: 'https://max.ru/imaxairu' },
            ],
            avatarUrl: '/resources/politics/imaxairu.png',
            avatarAlt: 'iMaxAI',
        },
        {
            title: 'Цифровая история',
            subtitle: 'Проект Егора Яковлева «Цифровая история».',
            links: [
                { label: 'Telegram', icon: 'telegram', href: 'https://t.me/egoryakovleff' },
                { label: 'MAX', icon: 'max', href: 'https://max.ru/dighistory' },
            ],
            avatarUrl: '/resources/politics/egoryakovleff.png',
            avatarAlt: 'Цифровая история',
        },
    ];
}
