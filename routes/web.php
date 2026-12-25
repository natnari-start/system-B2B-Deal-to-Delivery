<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AiController;
use App\Http\Controllers\CallController;
use App\Http\Controllers\CalendarFeedController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\DealController;
use App\Http\Controllers\DncController;
use App\Http\Controllers\PlaybookController;
use App\Http\Controllers\EmailController;
use App\Http\Controllers\EvidenceController;
use App\Http\Controllers\GuideController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\InstallController;
use App\Http\Controllers\InviteController;
use App\Http\Controllers\LeadController;
use App\Http\Controllers\LeadImportController;
use App\Http\Controllers\LineHookController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\NoticeController;
use App\Http\Controllers\PasswordController;
use App\Http\Controllers\ProductWebController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\Settings\AiSettingController;
use App\Http\Controllers\Settings\AuditController;
use App\Http\Controllers\Settings\BackupController;
use App\Http\Controllers\Settings\HubController;
use App\Http\Controllers\Settings\ImagesController;
use App\Http\Controllers\Settings\ListController;
use App\Http\Controllers\Settings\MailController;
use App\Http\Controllers\Settings\NotifyController;
use App\Http\Controllers\Settings\NotionController;
use App\Http\Controllers\Settings\OrgController;
use App\Http\Controllers\Settings\PrivacyController;
use App\Http\Controllers\Settings\RoleController;
use App\Http\Controllers\Settings\TeamController;
use App\Http\Controllers\Settings\UserController;
use App\Http\Controllers\Settings\WorkspaceController;
use App\Http\Controllers\Settings\WebController;
use App\Http\Controllers\StorageFileController;
use App\Http\Controllers\StorefrontController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\UpdateController;
use App\Http\Controllers\WebInquiryController;
use App\Http\Controllers\WorkspaceSwitchController;
use App\Http\Middleware\NeedsSpace;
use App\Models\Deal;
use App\Models\PlaybookVersion;
use App\Support\Permissions;
use Illuminate\Support\Facades\Route;

// ค่าที่ 3 ของ throttle แยกตัวนับของแต่ละหน้า ไม่งั้นทดสอบฐานข้อมูลบ่อยแล้วหน้าอื่นพลอยถูกจำกัดด้วย
// ตัวติดตั้งและอัปเดต InstallGate คุมว่าเปิดได้เมื่อไร
Route::prefix('install')->name('install.')->controller(InstallController::class)->group(function () {
    Route::get('/', 'index')->name('index');
    Route::get('database', 'database')->name('database');
    Route::post('database/test', 'testDatabase')->middleware('throttle:30,1,inst-db')->name('database.test');
    Route::post('database', 'saveDatabase')->middleware('throttle:30,1,inst-db')->name('database.save');
    Route::get('org', 'org')->name('org');
    Route::post('org', 'saveOrg')->name('org.save');
    Route::get('run', 'run')->name('run');
    Route::post('run/{step}', 'runStep')->name('step');
    Route::get('done', 'done')->name('done');
});
Route::get('update', [UpdateController::class, 'index'])->name('update.index');
Route::post('update', [UpdateController::class, 'run'])->middleware(['auth', 'throttle:6,1,update'])->name('update.run');
Route::get('storage/{path}', StorageFileController::class)->where('path', '.*')->name('storage.file');

// LINE แจ้งข้อความที่ส่งถึง OA ตรวจลายเซ็นทุกครั้ง
Route::post('hooks/line', LineHookController::class)->middleware('throttle:300,1,linehook')->name('hooks.line');

// คำเชิญเปิดได้ทั้งคนที่ยังไม่มีบัญชีและคนที่เข้าสู่ระบบอยู่
Route::controller(InviteController::class)->prefix('invite/{token}')->where(['token' => '[A-Za-z0-9]{48}'])->name('invite.')->group(function () {
    Route::get('/', 'show')->middleware('throttle:60,1,inv')->name('show');
    Route::post('/', 'accept')->middleware('throttle:20,1,inv-ok')->name('accept');
});

// ลูกค้ากดจากอีเมล ไม่ต้องเข้าสู่ระบบ
Route::controller(EmailController::class)->prefix('stop/{token}')->where(['token' => '[A-Za-z0-9]{48}'])->name('stop.')->middleware('throttle:30,1,stop')->group(function () {
    Route::get('/', 'stop')->name('show');
    Route::post('/', 'doStop')->name('do');
});

// หน้าเว็บแคตตาล็อก ลูกค้าเปิดโดยไม่ต้องเข้าสู่ระบบ
Route::prefix('products')->name('shop.')->controller(StorefrontController::class)->middleware(['web.open', 'throttle:240,1,shop'])->group(function () {
    Route::get('/', 'index')->name('index');
    Route::get('contact', 'contact')->name('contact');
    Route::post('contact', 'ask')->middleware('throttle:10,10,shopask')->name('ask');
    Route::get('privacy', 'privacy')->name('privacy');
    Route::get('sitemap.xml', 'sitemap')->name('sitemap');
    Route::get('c/{cat}/{slug?}', 'index')->whereNumber('cat')->name('cat');
    Route::get('{item}/{slug?}', 'show')->whereNumber('item')->name('item');
});

// ปฏิทินในมือถือดึงเอง ไม่ต้องเข้าสู่ระบบ
Route::get('cal/{key}.ics', [CalendarFeedController::class, 'show'])->where('key', '[A-Za-z0-9]{48}')->middleware('throttle:60,1,cal')->name('calendar.feed');

Route::middleware('guest')->group(function () {
    Route::get('login', [LoginController::class, 'show'])->name('login');
    Route::post('login', [LoginController::class, 'store'])->middleware('throttle:30,1,login');
    Route::get('forgot', [PasswordController::class, 'ask'])->name('password.request');
    Route::post('forgot', [PasswordController::class, 'send'])->middleware('throttle:6,1,forgot')->name('password.email');
    Route::get('reset/{token}', [PasswordController::class, 'show'])->name('password.reset');
    Route::post('reset', [PasswordController::class, 'save'])->middleware('throttle:10,1,reset')->name('password.update');
});

Route::middleware(['auth', 'ready'])->group(function () {
    Route::post('logout', [LoginController::class, 'destroy'])->name('logout');
    Route::get('/', HomeController::class)->name('home');
    Route::get('account', [AccountController::class, 'show'])->name('account');
    Route::put('account', [AccountController::class, 'update'])->name('account.update');
    Route::put('account/password', [AccountController::class, 'password'])->middleware('throttle:10,1,pw')->name('account.password');
    Route::post('account/calendar', [CalendarFeedController::class, 'store'])->middleware('throttle:10,1,calnew')->name('account.calendar');
    Route::delete('account/calendar', [CalendarFeedController::class, 'destroy'])->name('account.calendar.drop');
    Route::get('guide', [GuideController::class, 'index'])->name('guide.index');
    Route::get('guide/{topic}', [GuideController::class, 'show'])->name('guide.show');
    Route::controller(NoticeController::class)->group(function () {
        Route::get('notices', 'index')->name('notices.index');
        Route::get('notices/{notice}', 'open')->whereNumber('notice')->name('notices.open');
        Route::post('notices/read', 'read')->name('notices.read');
        Route::put('account/notify', 'topics')->name('account.notify');
        Route::post('account/link/{channel}', 'code')->whereIn('channel', ['line', 'telegram'])->middleware('throttle:20,1,ntcode')->name('account.link');
        Route::post('account/link/{channel}/check', 'check')->whereIn('channel', ['line', 'telegram'])->middleware('throttle:30,1,ntcheck')->name('account.link.check');
        Route::post('account/link/{channel}/drop', 'drop')->whereIn('channel', ['line', 'telegram'])->name('account.link.drop');
    });
    Route::post('workspace', WorkspaceSwitchController::class)->name('workspace.switch');
    Route::get('search', SearchController::class)->name('search');

    Route::middleware(['can:'.Permissions::LEADS, NeedsSpace::class])->controller(ReportController::class)->prefix('reports')->name('reports.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('{report}', 'show')->where('report', '[a-z]+')->name('show');
        Route::get('{report}/print', 'print')->where('report', '[a-z]+')->name('print');
        Route::get('{report}/excel', 'export')->where('report', '[a-z]+')->middleware('throttle:30,1,rep')->name('export');
    });

    Route::middleware(['can:'.Permissions::LEADS, NeedsSpace::class])->controller(WebInquiryController::class)->prefix('inquiries')->name('web.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('{inquiry}/done', 'done')->whereNumber('inquiry')->name('done');
        Route::post('{inquiry}/spam', 'spam')->whereNumber('inquiry')->middleware('can:'.Permissions::MANAGE)->name('spam');
    });

    Route::middleware(['can:'.Permissions::LEADS, NeedsSpace::class])->prefix('leads')->name('leads.')->group(function () {
        Route::controller(LeadController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('prep', 'prep')->name('prep');
            Route::get('create', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::prefix('{lead}')->whereNumber(['lead', 'contact', 'into'])->group(function () {
                Route::get('/', 'show')->name('show');
                Route::get('go', 'go')->withoutMiddleware(['can:'.Permissions::LEADS])->name('go');
                Route::get('panel', 'panel')->name('panel');
                Route::get('edit', 'edit')->name('edit');
                Route::put('/', 'update')->name('update');
                Route::put('status', 'status')->name('status');
                Route::post('contacts', 'addContact')->name('contacts.store');
                Route::put('contacts/{contact}', 'saveContact')->name('contacts.update');
                Route::delete('contacts/{contact}', 'dropContact')->name('contacts.destroy');
                Route::middleware('can:'.Permissions::MANAGE)->group(function () {
                    Route::delete('contacts/{contact}/personal', 'forgetContact')->name('contacts.forget');
                    Route::put('owner', 'assign')->name('assign');
                    Route::get('merge', 'merge')->name('merge');
                    Route::post('merge/{into}', 'doMerge')->name('merge.do');
                    Route::delete('/', 'destroy')->name('destroy');
                    Route::post('restore', 'restore')->name('restore');
                });
            });
            Route::middleware('can:'.Permissions::MANAGE)->group(function () {
                Route::post('transfer', 'transfer')->name('transfer');
                Route::get('export', 'export')->name('export');
            });
        });
        Route::middleware('can:'.Permissions::MANAGE)->controller(LeadImportController::class)->prefix('import')->group(function () {
            Route::get('/', 'show')->name('import');
            Route::get('template', 'template')->name('import.template');
            Route::post('check', 'check')->middleware('throttle:20,1,import')->name('import.check');
            Route::post('/', 'store')->name('import.store');
            Route::delete('/', 'cancel')->name('import.cancel');
        });
    });

    Route::middleware(['can:'.Permissions::LEADS, NeedsSpace::class])->group(function () {
        Route::controller(EvidenceController::class)->group(function () {
            Route::post('leads/{lead}/sources/fetch', 'fetch')->whereNumber('lead')->middleware('throttle:20,1,webread')->name('sources.fetch');
            Route::post('leads/{lead}/sources', 'store')->whereNumber('lead')->name('sources.store');
            Route::post('leads/{lead}/facts', 'addFact')->whereNumber('lead')->name('facts.store');
            Route::post('leads/{lead}/facts/{fact}/end', 'endFact')->whereNumber(['lead', 'fact'])->name('facts.end');
            Route::prefix('sources/{source}')->whereNumber('source')->name('sources.')->group(function () {
                Route::get('/', 'show')->name('show');
                Route::put('/', 'update')->name('update');
                Route::put('approve', 'approve')->name('approve');
                Route::post('drop', 'drop')->name('drop');
                Route::get('file', 'file')->name('file');
            });
        });
        Route::controller(CallController::class)->group(function () {
            Route::get('calls', 'index')->name('calls.index');
            Route::get('calls/new', 'pick')->name('calls.pick');
            Route::get('pitches', 'pitch')->name('calls.pitch');
            Route::get('leads/{lead}/calls/new', 'create')->whereNumber('lead')->name('calls.create');
            Route::post('leads/{lead}/calls', 'store')->whereNumber('lead')->name('calls.store');
            Route::prefix('calls/{call}')->whereNumber('call')->name('calls.')->group(function () {
                Route::get('panel', 'panel')->name('panel');
                Route::get('edit', 'edit')->name('edit');
                Route::put('/', 'update')->name('update');
                Route::post('void', 'void')->name('void');
            });
        });
        Route::controller(EmailController::class)->group(function () {
            Route::get('emails', 'index')->name('emails.index');
            Route::post('leads/{lead}/emails', 'store')->whereNumber('lead')->name('emails.store');
            Route::prefix('emails/{email}')->whereNumber(['email', 'item'])->name('emails.')->group(function () {
                Route::get('/', 'show')->name('show');
                Route::get('panel', 'panel')->name('panel');
                Route::put('/', 'update')->middleware('throttle:40,1,mailsave')->name('update');
                Route::delete('/', 'destroy')->name('destroy');
                Route::post('void', 'void')->name('void');
                Route::get('files/{item}', 'file')->name('file');
            });
        });
        Route::controller(DncController::class)->group(function () {
            Route::post('leads/{lead}/dnc', 'lead')->whereNumber('lead')->name('dnc.lead');
            Route::post('leads/{lead}/contract', 'contract')->whereNumber('lead')->middleware('can:'.Permissions::MANAGE)->name('dnc.contract');
            Route::post('leads/{lead}/contacts/{contact}/dnc', 'contact')->whereNumber(['lead', 'contact'])->name('dnc.contact');
            Route::put('leads/{lead}/contacts/{contact}/informed', 'informed')->whereNumber(['lead', 'contact'])->name('leads.contacts.informed');
            Route::prefix('dnc')->name('dnc.')->whereNumber('event')->group(function () {
                Route::get('/', 'index')->name('index');
                Route::post('/', 'store')->name('store');
                Route::get('{event}/panel', 'panel')->name('panel');
                Route::put('{event}/lift', 'lift')->middleware('can:'.Permissions::MANAGE)->name('lift');
            });
        });
    });

    // ปฏิทินและหน้าดีล ทีมสนับสนุนเปิดได้เฉพาะงานของตัวเอง ตรวจในตัวควบคุม
    Route::get('tasks/{task}/go', [TaskController::class, 'go'])->whereNumber('task')->name('tasks.go');
    Route::middleware(NeedsSpace::class)->controller(TaskController::class)->prefix('tasks')->name('tasks.')->whereNumber('task')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('new', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::get('{task}', 'show')->name('show');
        Route::post('{task}/start', 'start')->name('start');
        Route::post('{task}/finish', 'finish')->name('finish');
        Route::post('{task}/move', 'move')->name('move');
        Route::post('{task}/assign', 'assign')->name('assign');
        Route::post('{task}/cancel', 'cancel')->name('cancel');
    });
    Route::middleware(NeedsSpace::class)->controller(DealController::class)->group(function () {
        Route::get('deals/{deal}', 'show')->whereNumber('deal')->name('deals.show');
        Route::middleware('can:'.Permissions::LEADS)->group(function () {
            Route::get('leads/{lead}/deals/new', 'create')->whereNumber('lead')->name('deals.create');
            Route::post('leads/{lead}/deals', 'store')->whereNumber('lead')->name('deals.store');
            Route::get('deals', 'index')->name('deals.index');
            Route::prefix('deals/{deal}')->name('deals.')->where(['deal' => '[0-9]+', 'payment' => '[0-9]+', 'receipt' => '[0-9]+', 'item' => implode('|', array_keys(Deal::CHECKS))])->group(function () {
                Route::get('panel', 'panel')->name('panel');
                Route::get('edit', 'edit')->name('edit');
                Route::put('/', 'update')->name('update');
                Route::delete('/', 'destroy')->name('destroy');
                Route::post('restore', 'restore')->name('restore');
                Route::get('stage', 'stage')->name('stage');
                Route::post('stage', 'move')->name('move');
                Route::post('pause', 'pause')->name('pause');
                Route::post('lose', 'lose')->name('lose');
                Route::post('resume', 'resume')->name('resume');
                Route::put('checks/{item}', 'check')->name('check');
                Route::get('plan', 'plan')->name('plan');
                Route::post('plan', 'savePlan')->name('plan.save');
                Route::get('plans', 'plans')->name('plans');
                Route::post('payments', 'addPayment')->name('payments.store');
                Route::put('payments/{payment}', 'savePayment')->name('payments.update');
                Route::delete('payments/{payment}', 'dropPayment')->name('payments.destroy');
                Route::post('payments/{payment}/receive', 'receive')->name('payments.receive');
                Route::post('receipts/{receipt}/void', 'voidReceipt')->name('receipts.void');
            });
        });
    });

    Route::middleware([NeedsSpace::class, 'can:'.Permissions::LEADS])->controller(AiController::class)->name('ai.')->whereNumber(['run', 'lead'])->group(function () {
        Route::get('ai', 'index')->name('index');
        Route::post('ai/preview', 'preview')->middleware('throttle:30,1,aiprev')->name('preview');
        Route::post('ai/start', 'start')->middleware('throttle:20,1,aistart')->name('start');
        Route::get('ai/runs/{run}', 'show')->name('show');
        Route::post('ai/runs/{run}/work', 'work')->middleware('throttle:20,1,aiwork')->name('work');
        Route::get('ai/runs/{run}/sent', 'sent')->name('sent');
        Route::post('ai/runs/{run}/verdict', 'verdict')->name('verdict');
        Route::post('leads/{lead}/brief', 'brief')->name('brief');
    });

    // คู่มือขาย ทุกคนอ่านได้ คนแก้แคตตาล็อกได้แก้ร่างและเผยแพร่ได้
    Route::middleware(NeedsSpace::class)->controller(PlaybookController::class)->prefix('playbook')->name('playbook.')->where(['section' => implode('|', array_keys(PlaybookVersion::SECTIONS)), 'blocker' => implode('|', array_keys(Deal::BLOCKERS)), 'no' => '[0-9]{1,9}'])->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('blockers', 'blockers')->name('blockers');
        Route::get('versions', 'versions')->name('versions');
        Route::middleware('can:'.Permissions::CATALOG)->group(function () {
            Route::get('draft', 'draft')->name('draft');
            Route::post('draft', 'start')->name('start');
            Route::delete('draft', 'discard')->name('discard');
            Route::post('draft/preview', 'preview')->middleware('throttle:60,1,pbprev')->name('preview');
            Route::post('draft/publish', 'publish')->name('publish');
            Route::post('draft/notion', 'import')->middleware('throttle:20,1,pbnotion')->name('import');
            Route::post('draft/copy', 'copy')->name('copy');
            Route::get('draft/blockers/{blocker}', 'editBlocker')->name('blockers.edit');
            Route::put('draft/blockers/{blocker}', 'updateBlocker')->name('blockers.update');
            Route::get('draft/{section}', 'edit')->name('edit');
            Route::put('draft/{section}', 'update')->name('update');
            Route::post('versions/{no}/restore', 'restore')->name('restore');
        });
        Route::get('{section}', 'section')->name('section');
    });

    Route::middleware(NeedsSpace::class)->controller(CatalogController::class)->prefix('catalog')->name('catalog.')->whereNumber(['product', 'vendor'])->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('vendors', 'vendors')->name('vendors');
        Route::get('{product}/panel', 'panel')->name('panel');
        Route::middleware('can:'.Permissions::CATALOG)->group(function () {
            Route::post('/', 'store')->name('store');
            Route::put('{product}', 'update')->name('update');
            Route::delete('{product}', 'destroy')->name('destroy');
            Route::post('{product}/restore', 'restore')->name('restore');
            Route::controller(ProductWebController::class)->prefix('{product}/web')->whereNumber(['product', 'photo'])->group(function () {
                Route::get('/', 'edit')->name('web');
                Route::put('/', 'update')->name('web.update');
                Route::post('photos', 'photos')->middleware('throttle:30,1,pphoto')->name('web.photos');
                Route::post('photos/{photo}/cover', 'cover')->name('web.cover');
                Route::delete('photos/{photo}', 'drop')->name('web.photo.drop');
            });
            Route::post('copy', 'copy')->name('copy');
            Route::post('vendors', 'saveVendor')->name('vendors.store');
            Route::put('vendors/{vendor}', 'saveVendor')->name('vendors.update');
            Route::delete('vendors/{vendor}', 'dropVendor')->name('vendors.destroy');
        });
    });

    Route::prefix('settings')->name('settings.')->group(function () {
        Route::get('/', [HubController::class, 'index'])->middleware('can:'.Permissions::HUB)->name('index');

        // ผู้จัดการทีมใช้ได้ ทุกคำสั่งทำกับพื้นที่ทำงานที่เปิดอยู่เท่านั้น
        Route::middleware('can:'.Permissions::TEAM)->controller(TeamController::class)->prefix('team')->name('team.')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('invite', 'invite')->middleware('throttle:30,1,invite')->name('invite');
            Route::post('invite/{invite}/renew', 'renew')->whereNumber('invite')->middleware('throttle:30,1,invite')->name('renew');
            Route::post('invite/{invite}/cancel', 'cancel')->whereNumber('invite')->name('cancel');
            Route::get('{member}/panel', 'panel')->whereNumber('member')->name('panel');
            Route::put('{member}/role', 'role')->whereNumber('member')->name('role');
            Route::post('{member}/remove', 'remove')->whereNumber('member')->name('remove');
        });
        Route::middleware(['can:'.Permissions::MANAGE, NeedsSpace::class])->controller(ListController::class)->prefix('lists')->name('lists')->where(['kind' => implode('|', array_keys(ListController::KINDS)), 'id' => '[0-9]+'])->group(function () {
            Route::get('/', 'index');
            Route::post('{kind}', 'save')->name('.store');
            Route::put('{kind}/{id}', 'save')->name('.update');
            Route::delete('{kind}/{id}', 'destroy')->name('.destroy');
        });
        Route::middleware('can:'.Permissions::AUDIT)->controller(AuditController::class)->prefix('audit')->name('audit.')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('export', 'export')->name('export');
            Route::get('{log}/panel', 'panel')->whereNumber('log')->name('panel');
        });

        Route::middleware('can:'.Permissions::SETTINGS)->group(function () {
            Route::get('appearance', [HubController::class, 'appearance'])->name('appearance');
            Route::put('appearance', [HubController::class, 'updateAppearance'])->name('appearance.update');
            Route::get('images', [ImagesController::class, 'edit'])->name('images');
            Route::put('images', [ImagesController::class, 'update'])->name('images.update');
            Route::get('privacy', [PrivacyController::class, 'edit'])->name('privacy');
            Route::put('privacy', [PrivacyController::class, 'update'])->name('privacy.update');
            Route::put('privacy/keep', [PrivacyController::class, 'keep'])->name('privacy.keep');
            Route::delete('demo', [BackupController::class, 'demo'])->name('demo');
            Route::get('org', [OrgController::class, 'edit'])->name('org');
            Route::put('org', [OrgController::class, 'update'])->name('org.update');

            Route::resource('workspaces', WorkspaceController::class)->only(['index', 'store', 'update']);
            Route::post('workspaces/{workspace}/active', [WorkspaceController::class, 'active'])->name('workspaces.active');

            Route::get('users/{user}/panel', [UserController::class, 'panel'])->name('users.panel');
            Route::post('users/{user}/active', [UserController::class, 'active'])->name('users.active');
            Route::post('users/{user}/link', [UserController::class, 'link'])->middleware('throttle:20,1,userlink')->name('users.link');
            Route::resource('users', UserController::class)->only(['index', 'update']);

            Route::get('roles', [RoleController::class, 'index'])->name('roles.index');
            Route::put('roles', [RoleController::class, 'update'])->name('roles.update');

            Route::get('mail', [MailController::class, 'edit'])->name('mail');
            Route::put('mail', [MailController::class, 'update'])->name('mail.update');
            Route::post('mail/test', [MailController::class, 'test'])->middleware('throttle:6,1,mailtest')->name('mail.test');
            Route::post('mail/off', [MailController::class, 'off'])->name('mail.off');

            Route::get('web', [WebController::class, 'edit'])->name('web');
            Route::put('web', [WebController::class, 'update'])->name('web.update');
            Route::controller(AiSettingController::class)->prefix('ai')->name('ai')->group(function () {
                Route::get('/', 'edit');
                Route::put('/', 'update')->name('.update');
                Route::put('key', 'key')->middleware('throttle:10,1,aikey')->name('.key');
                Route::post('test', 'test')->middleware('throttle:6,1,aitest')->name('.test');
                Route::post('refresh', 'refresh')->middleware('throttle:6,1,airef')->name('.refresh');
                Route::post('off', 'off')->name('.off');
            });
            Route::get('notion', [NotionController::class, 'edit'])->name('notion');
            Route::put('notion', [NotionController::class, 'update'])->middleware('throttle:10,1,notion')->name('notion.update');
            Route::post('notion/off', [NotionController::class, 'off'])->name('notion.off');

            Route::controller(NotifyController::class)->prefix('notify')->group(function () {
                Route::get('/', 'edit')->name('notify');
                Route::put('/', 'update')->name('notify.update');
                Route::put('channel/{channel}', 'channel')->whereIn('channel', ['line', 'telegram'])->middleware('throttle:20,1,ntset')->name('notify.channel');
                Route::post('channel/{channel}/off', 'off')->whereIn('channel', ['line', 'telegram'])->name('notify.off');
                Route::post('channel/{channel}/test', 'test')->whereIn('channel', ['line', 'telegram'])->middleware('throttle:10,1,nttest')->name('notify.test');
                Route::post('group', 'group')->middleware('throttle:20,1,ntcode')->name('notify.group');
                Route::post('targets/{target}/drop', 'drop')->whereNumber('target')->name('notify.drop');
            });

            Route::get('backup', [BackupController::class, 'index'])->name('backup');
            Route::post('backup', [BackupController::class, 'store'])->middleware('throttle:6,1,backup')->name('backup.store');
            Route::get('backup/{name}', [BackupController::class, 'download'])->name('backup.download');
            Route::delete('backup/{name}', [BackupController::class, 'destroy'])->name('backup.delete');
        });
    });
});

// หน้ารวม component ทั้งหมด ใช้ตรวจหน้าตาตอนพัฒนา ไม่มีในชุดติดตั้ง
if (app()->environment('local', 'testing') && is_file(resource_path('views/dev/ui.blade.php'))) {
    Route::view('dev/ui', 'dev.ui')->middleware(['auth', 'ready'])->name('dev.ui');
}
