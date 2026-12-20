<?php

declare(strict_types=1);

use App\Controller\BibleController;
use App\Controller\PickerController;
use App\Controller\SiteController;
use Yiisoft\Router\Group;
use Yiisoft\Router\Route;

return [
    Group::create()
        ->routes(
            Route::get('/')
                ->action([SiteController::class, 'index'])
                ->name('home'),
            Route::get('/biblia/{version}/{book}/{chapter:\d+}')
                ->action([BibleController::class, 'read'])
                ->name('bible.read'),
            Route::get('/biblia/{version}/{book}')
                ->action([BibleController::class, 'read'])
                ->name('bible.read.book'),
            Route::get('/biblia/{version}')
                ->action([BibleController::class, 'read'])
                ->name('bible.read.version'),
            Route::get('/comparar/{book}/{chapter:\d+}')
                ->action([BibleController::class, 'compareFriendly'])
                ->name('bible.compare.read'),
            Route::get('/comparar/{book}')
                ->action([BibleController::class, 'compareFriendly'])
                ->name('bible.compare.book'),
            Route::get('/bible')
                ->action([BibleController::class, 'index'])
                ->name('bible.index'),
            Route::get('/bible/compare')
                ->action([BibleController::class, 'compare'])
                ->name('bible.compare'),
            Route::get('/bible/search')
                ->action([BibleController::class, 'search'])
                ->name('bible.search'),
            Route::get('/about')
                ->action([SiteController::class, 'about'])
                ->name('site.about'),
            Route::get('/sitemap.xml')
                ->action([SiteController::class, 'sitemap'])
                ->name('site.sitemap'),
            Route::get('/api/chapters')
                ->action([BibleController::class, 'apiChapters'])
                ->name('api.chapters'),
            Route::get('/api/pickers/version')
                ->action([PickerController::class, 'version'])
                ->name('api.pickers.version'),
            Route::get('/api/pickers/book')
                ->action([PickerController::class, 'book'])
                ->name('api.pickers.book'),
        ),
];
