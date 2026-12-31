import { Component } from '@angular/core';
import { TuiTitle } from '@taiga-ui/core';

import { Breadcrumb, Breadcrumbs } from '../../shared/breadcrumbs/breadcrumbs';
import { LinkGrid, LinkGridItem } from '../../shared/link-grid/link-grid';

@Component({
    imports: [Breadcrumbs, LinkGrid, TuiTitle],
    selector: 'app-materials',
    styleUrl: './materials.css',
    templateUrl: './materials.html',
})
export class Materials {
    protected readonly breadcrumbs: Breadcrumb[] = [{ label: 'Главная', link: '/' }, { label: 'Учебники, курсы и ссылки' }];
    protected readonly books: LinkGridItem[] = [
        {
            title: 'PHP мануал',
            subtitle: 'Официальный мануал по PHP на русском языке.',
            href: 'https://php.net/manual/ru/',
            avatarUrl: 'https://php.net/images/logo.php',
            avatarAlt: 'PHP',
        },
        {
            title: 'PHP: правильный путь',
            subtitle: 'Сборник рекомендаций по эффективному и правильному использованию PHP.',
            href: 'https://phptherightway.com',
            avatarUrl: 'https://phptherightway.com/images/favicon.png',
            avatarAlt: 'PHP: правильный путь',
        },
        {
            title: 'Блог Сергея Мухина',
            subtitle: 'О новых релизах PHP, функционале, PHP, MySQL и Nginx.',
            href: 'https://sergeymukhin.com',
            avatarUrl: 'https://sergeymukhin.com/assets/images/blog/boroda.jpg',
            avatarAlt: 'Сергей Мухин',
        },
        {
            title: 'Awesome PHP',
            subtitle: 'Сборник лучших библиотек, ресурсов и материалов по PHP.',
            href: 'https://github.com/ziadoz/awesome-php',
            avatarUrl: 'https://avatars2.githubusercontent.com/u/645637',
            avatarAlt: 'Awesome PHP',
        },
        {
            title: 'Symfony: The Fast Track',
            subtitle: 'Книги по фреймворку Symfony.',
            href: 'https://symfony.com/book',
            avatarUrl: 'https://symfony.com/images/the-fast-track-book/covers/6.4/en.png',
            avatarAlt: 'Symfony: The Fast Track',
        },
        {
            title: 'Refactoring Guru',
            subtitle: 'Паттерны проектирования, рефакторинг и приёмы работы с кодом на PHP.',
            href: 'https://refactoring.guru/ru/design-patterns/php',
            avatarUrl: 'https://refactoring.guru/favicon.png',
            avatarAlt: 'Refactoring Guru',
        },
        {
            title: 'Stitcher.io',
            subtitle: 'Блог Brent Roose о PHP: внутренности, архитектура и производительность.',
            href: 'https://stitcher.io/',
            avatarUrl: 'https://stitcher.io/favicon/apple-touch-icon.png',
            avatarAlt: 'Stitcher.io',
        },
        {
            title: 'PHP-FIG PSR',
            subtitle: 'Стандарты PHP-FIG: PSR-4, PSR-12, PSR-7 и другие рекомендации сообщества.',
            href: 'https://www.php-fig.org/psr/',
            avatarUrl: 'https://www.php-fig.org/apple-touch-icon.png',
            avatarAlt: 'PHP-FIG PSR',
        },
    ];
    protected readonly videoCourses: LinkGridItem[] = [
        {
            title: 'OTUS. Онлайн-образование',
            subtitle: 'Бесплатные уроки и вебинары по программированию, аналитике, машинному обучению и менеджменту.',
            links: [
                { label: 'VK Видео', icon: 'vk', href: 'https://vkvideo.ru/@otusru' },
                { label: 'YouTube', icon: 'youtube', href: 'https://www.youtube.com/@otus_education' },
            ],
            avatarUrl: '/resources/video_courses/otus.png',
            avatarAlt: 'OTUS',
        },
        {
            title: 'HighLoad++',
            subtitle: 'Доклады с конференций HighLoad++, TokenConf, InoThings++ и РИТ++.',
            links: [
                { label: 'VK Видео', icon: 'vk', href: 'https://vkvideo.ru/@highloadconference' },
                { label: 'YouTube', icon: 'youtube', href: 'https://www.youtube.com/channel/UCwHL6WHUarjGfUM_586me8w' },
            ],
            avatarUrl: '/resources/video_courses/highload.png',
            avatarAlt: 'HighLoad++',
        },
        {
            title: 'CodeFest',
            subtitle: 'Канал конференции разработчиков о разработке, управлении проектами и тестировании.',
            links: [
                { label: 'VK Видео', icon: 'vk', href: 'https://vkvideo.ru/@codefest' },
                { label: 'YouTube', icon: 'youtube', href: 'https://www.youtube.com/channel/UCH8zwr3rJOcgCApR_5z31cw' },
            ],
            avatarUrl: '/resources/video_courses/codefestru.png',
            avatarAlt: 'CodeFest',
        },
        {
            title: 'CutCodeRu',
            subtitle: 'Обучающие материалы по Laravel, PHP и JavaScript.',
            links: [{ label: 'YouTube', icon: 'youtube', href: 'https://www.youtube.com/@CutCodeRu' }],
            avatarUrl: '/resources/video_courses/cutcoderu.png',
            avatarAlt: 'CutCodeRu',
        },
        {
            title: 'HabraHabr',
            subtitle: 'Официальный канал сообщества «Хабрахабр».',
            links: [
                { label: 'VK Видео', icon: 'vk', href: 'https://vkvideo.ru/@habr' },
                { label: 'YouTube', icon: 'youtube', href: 'https://www.youtube.com/channel/UCd_sTwKqVrweTt4oAKY5y4w' },
            ],
            avatarUrl: '/resources/video_courses/habrahabr.png',
            avatarAlt: 'HabraHabr',
        },
        {
            title: 'Postgres Professional',
            subtitle: 'Семинары, лекции и учебные материалы по PostgreSQL.',
            links: [
                { label: 'VK Видео', icon: 'vk', href: 'https://vkvideo.ru/@postgrespro' },
                { label: 'YouTube', icon: 'youtube', href: 'https://www.youtube.com/channel/UCawnwMqZ6JeoSiEhrS6X69A' },
            ],
            avatarUrl: '/resources/video_courses/postgres_pro.png',
            avatarAlt: 'Postgres Professional',
        },
        {
            title: 'AvitoTech',
            subtitle: 'Доклады инженеров Авито о разработке, высоких нагрузках, архитектуре и технологиях.',
            links: [
                { label: 'VK Видео', icon: 'vk', href: 'https://vkvideo.ru/@avitotech' },
                { label: 'YouTube', icon: 'youtube', href: 'https://www.youtube.com/@AvitoTech' },
            ],
            avatarUrl: '/resources/video_courses/avito.png',
            avatarAlt: 'AvitoTech',
        },
        {
            title: 'Егор Бугаенко',
            subtitle: 'Лекции, выступления и интервью о программировании и управлении.',
            links: [
                { label: 'VK Видео', icon: 'vk', href: 'https://vkvideo.ru/@yegor256news' },
                { label: 'YouTube', icon: 'youtube', href: 'https://www.youtube.com/@yegor256' },
            ],
            avatarUrl: '/resources/video_courses/yegor256.png',
            avatarAlt: 'Егор Бугаенко',
        },
        {
            title: 'Организованное программирование',
            subtitle: 'Подкаст Кирилла Мокевнина о разработке, архитектуре и организации команд.',
            links: [
                { label: 'VK Видео', icon: 'vk', href: 'https://vkvideo.ru/@orgprog/all' },
                { label: 'YouTube', icon: 'youtube', href: 'https://www.youtube.com/@mokevnin' },
            ],
            avatarUrl: '/resources/video_courses/orgprog.png',
            avatarAlt: 'Организованное программирование',
        },
        {
            title: 'Yandex for Developers',
            subtitle: 'Митапы, конференции и доклады инженеров Яндекса о технологиях и разработке.',
            links: [
                { label: 'VK Видео', icon: 'vk', href: 'https://vkvideo.ru/@yandex4developers' },
                { label: 'YouTube', icon: 'youtube', href: 'https://www.youtube.com/@YandexforDevelopers' },
            ],
            avatarUrl: '/resources/video_courses/yandex_developers.png',
            avatarAlt: 'Yandex for Developers',
        },
        {
            title: 'Yandex for Backend',
            subtitle: 'Доклады бэкенд-инженеров Яндекса о высоких нагрузках, архитектуре и распределённых системах.',
            links: [{ label: 'YouTube', icon: 'youtube', href: 'https://www.youtube.com/@YandexforBackend' }],
            avatarUrl: '/resources/video_courses/yandex_backend.png',
            avatarAlt: 'Yandex for Backend',
        },
        {
            title: 'Яндекс Образование',
            subtitle: 'Лекции, мастер-классы и записи докладов для IT-специалистов, студентов и школьников.',
            links: [
                { label: 'VK Видео', icon: 'vk', href: 'https://vkvideo.ru/@yandex_education' },
                { label: 'YouTube', icon: 'youtube', href: 'https://www.youtube.com/@Education_Yandex' },
            ],
            avatarUrl: '/resources/video_courses/yandex_education.png',
            avatarAlt: 'Яндекс Образование',
        },
    ];
    protected readonly usefulLinks: LinkGridItem[] = [
        {
            title: 'externals.io',
            subtitle: 'Обсуждения PHP internals с внешним миром.',
            href: 'https://externals.io/',
            avatarUrl: 'https://externals.io/assets/images/apple-touch-icon.png',
            avatarAlt: 'externals.io',
        },
        {
            title: '3v4l.org',
            subtitle: 'Запуск и сравнение PHP-кода на разных версиях языка.',
            href: 'https://3v4l.org/',
            avatarUrl: 'https://3v4l.org/s/site_thumb.png',
            avatarAlt: '3v4l.org',
        },
        {
            title: 'regex101',
            subtitle: 'Проверка и отладка регулярных выражений PCRE2 (PHP).',
            href: 'https://regex101.com/',
            avatarUrl: 'https://regex101.com/static/assets/icons/apple-icon-180.png',
            avatarAlt: 'regex101',
        },
        {
            title: 'Packagist',
            subtitle: 'Основной репозиторий пакетов PHP и Composer.',
            href: 'https://packagist.org/',
            avatarUrl: 'https://packagist.org/apple-touch-icon.png',
            avatarAlt: 'Packagist',
        },
        {
            title: 'php/php-src',
            subtitle: 'Исходный код PHP: ядро, расширения, тесты и история изменений.',
            href: 'https://github.com/php/php-src',
            avatarUrl: 'https://avatars.githubusercontent.com/u/25158?v=4',
            avatarAlt: 'php-src',
        },
        {
            title: 'PHPSandbox Play',
            subtitle: 'Запуск любого публичного Composer-пакета в изолированном PHP-окружении.',
            href: 'https://play.phpsandbox.io/',
            avatarUrl: 'https://play.phpsandbox.io/favicon.svg',
            avatarAlt: 'PHPSandbox Play',
        },
    ];
}
