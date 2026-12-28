<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\Admin\AdminAuthController;
use App\Http\Controllers\Admin\BlogCommentAdminController;
use App\Http\Controllers\Admin\BlogPostAdminController;
use App\Http\Controllers\Admin\BookAdminController;
use App\Http\Controllers\Admin\ClientAdminController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\LoginLogAdminController;
use App\Http\Controllers\Admin\MediaLibraryController;
use App\Http\Controllers\Admin\OffsiteOrderAdminController;
use App\Http\Controllers\Admin\OrderAdminController;
use App\Http\Controllers\Admin\ReviewAdminController;
use App\Http\Controllers\Admin\SendCloudDiagnosticController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\EmailVerificationController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\BlogController;
use App\Http\Controllers\BookController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CatalogueController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\CronController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\InstallerController;
use App\Http\Controllers\ManuscriptController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\PhoneVerificationController;
use App\Http\Controllers\ReviewController;
use Illuminate\Support\Facades\Route;

Route::get('/installer/{token}', [InstallerController::class, 'index'])->name('installer.index');
Route::get('/installer/{token}/migrer', [InstallerController::class, 'migrate'])->name('installer.migrate');
Route::get('/installer/{token}/donnees', [InstallerController::class, 'seed'])->name('installer.seed');
Route::get('/installer/{token}/vider-caches', [InstallerController::class, 'clearCaches'])->name('installer.clear-caches');

Route::get('/cron/{token}/anniversaires', [CronController::class, 'birthdays'])->name('cron.birthdays');
Route::get('/cron/{token}/nouveautes', [CronController::class, 'nouveautes'])->name('cron.nouveautes');
Route::get('/cron/{token}/taches-admin', [CronController::class, 'adminTasks'])->name('cron.admin-tasks');
Route::get('/cron/{token}/statistiques', [CronController::class, 'dailyStats'])->name('cron.stats');
Route::get('/cron/{token}/migrer-refs-hors-site', [CronController::class, 'migrateOffsiteRefs'])->name('cron.migrate-offsite-refs');

// Appelée par les serveurs de PayPlug, jamais par le navigateur du client
// (pas de session/cookie à attendre) — donc hors du groupe "auth" ci-dessous.
// Pas de jeton dans l'URL : la vérification se fait en revérifiant chaque
// paiement auprès de PayPlug, jamais sur la foi du contenu reçu ici (voir
// CheckoutController::payplugNotifier()).
Route::post('/commande/payplug/notifier', [CheckoutController::class, 'payplugNotifier'])->name('commande.payplug.notifier');

Route::get('/', HomeController::class)->name('home');
Route::get('/catalogue', CatalogueController::class)->name('catalogue');
Route::get('/livre/{book:slug}', BookController::class)->name('book.show');
Route::post('/livre/{book:slug}/avis', [ReviewController::class, 'store'])->name('reviews.store');

Route::get('/blog', [BlogController::class, 'index'])->name('blog.index');
Route::get('/blog/{blogPost:slug}', [BlogController::class, 'show'])->name('blog.show');

Route::get('/a-propos', [PageController::class, 'apropos'])->name('apropos');
Route::get('/contact', [PageController::class, 'contact'])->name('contact');
Route::post('/contact', [ContactController::class, 'store'])->name('contact.store');
Route::get('/mentions-legales', [PageController::class, 'mentions'])->name('mentions');
Route::get('/cgv', [PageController::class, 'cgv'])->name('cgv');
Route::get('/confidentialite', [PageController::class, 'confidentialite'])->name('confidentialite');

Route::get('/panier', [CartController::class, 'index'])->name('panier');
Route::post('/panier/{book:slug}/ajouter', [CartController::class, 'add'])->name('panier.add');
Route::post('/panier/{book:slug}/quantite', [CartController::class, 'updateQty'])->name('panier.qty');
Route::delete('/panier/{book:slug}', [CartController::class, 'remove'])->name('panier.remove');

Route::middleware('guest')->group(function () {
    Route::get('/connexion', [AuthController::class, 'show'])->name('login');
    Route::post('/connexion', [AuthController::class, 'login'])->name('login.attempt');
    Route::post('/inscription', [AuthController::class, 'register'])->name('register');

    Route::get('/mot-de-passe-oublie', [PasswordResetController::class, 'request'])->name('password.request');
    Route::post('/mot-de-passe-oublie', [PasswordResetController::class, 'email'])->name('password.email');
    Route::get('/reinitialiser-mot-de-passe/{token}', [PasswordResetController::class, 'reset'])->name('password.reset');
    Route::post('/reinitialiser-mot-de-passe', [PasswordResetController::class, 'update'])->name('password.update');
});
Route::post('/deconnexion', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/email/verifier', [EmailVerificationController::class, 'notice'])->name('verification.notice');
    Route::get('/email/verifier/{id}/{hash}', [EmailVerificationController::class, 'verify'])
        ->middleware('signed')->name('verification.verify');
    Route::post('/email/renvoyer', [EmailVerificationController::class, 'resend'])
        ->middleware('throttle:6,1')->name('verification.send');

    Route::get('/compte', [AccountController::class, 'index'])->name('compte');
    Route::post('/compte/profil', [AccountController::class, 'updateProfil'])->name('compte.profil');
    Route::post('/compte/supprimer', [AccountController::class, 'destroy'])->name('compte.destroy');
    Route::post('/compte/adresses', [AccountController::class, 'storeAddress'])->name('compte.adresses.store');
    Route::put('/compte/adresses/{address}', [AccountController::class, 'updateAddress'])->name('compte.adresses.update');
    Route::delete('/compte/adresses/{address}', [AccountController::class, 'destroyAddress'])->name('compte.adresses.destroy');
    Route::post('/compte/adresses/{address}/preferee', [AccountController::class, 'setPreferredAddress'])->name('compte.adresses.preferer');
    Route::get('/compte/commandes/{order}/facture', [AccountController::class, 'invoice'])->name('compte.invoice');
    Route::get('/compte/commandes-hors-site/{offsiteOrder}/facture', [AccountController::class, 'offsiteInvoice'])->name('compte.offsite-invoice');
    Route::post('/compte/fidelite/echanger', [AccountController::class, 'redeemSap'])->name('compte.fidelite.echanger');
    Route::get('/compte/telephone/valider', [PhoneVerificationController::class, 'show'])->name('compte.telephone.valider');
    Route::post('/compte/telephone/valider', [PhoneVerificationController::class, 'verify'])->name('compte.telephone.verifier');
    Route::post('/compte/telephone/renvoyer', [PhoneVerificationController::class, 'resend'])->name('compte.telephone.renvoyer');

    Route::get('/envoyer-manuscrit', [ManuscriptController::class, 'show'])->name('manuscrit.show');
    Route::post('/envoyer-manuscrit', [ManuscriptController::class, 'store'])->name('manuscrit.store');

    Route::post('/blog/{blogPost:slug}/coeur', [BlogController::class, 'toggleLike'])->name('blog.like');
    Route::post('/blog/{blogPost:slug}/commentaires', [BlogController::class, 'storeComment'])->name('blog.comments.store');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/commande', [CheckoutController::class, 'show'])->name('commande');
    Route::post('/commande/livraison', [CheckoutController::class, 'saveLivraison'])->name('commande.livraison');
    Route::post('/commande/paiement', [CheckoutController::class, 'savePaiement'])->name('commande.paiement');
    Route::post('/commande/valider', [CheckoutController::class, 'placeOrder'])->name('commande.valider');
    Route::post('/commande/payplug/creer', [CheckoutController::class, 'createPayPlugPayment'])->name('commande.payplug.creer');
    Route::get('/commande/payplug/retour', [CheckoutController::class, 'payplugRetour'])->name('commande.payplug.retour');
    Route::post('/commande/retour', [CheckoutController::class, 'back'])->name('commande.retour');
    Route::post('/commande/reinitialiser', [CheckoutController::class, 'reset'])->name('commande.reset');
});

Route::prefix('admin')->name('admin.')->group(function () {
    Route::middleware('guest:admin')->group(function () {
        Route::get('/connexion', [AdminAuthController::class, 'showLogin'])->name('login');
        Route::post('/connexion', [AdminAuthController::class, 'login'])->name('login.attempt');
    });

    Route::middleware('auth:admin')->group(function () {
        Route::post('/deconnexion', [AdminAuthController::class, 'logout'])->name('logout');
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
        Route::post('/codes-promo', [DashboardController::class, 'storePromo'])->name('promo.store');

        Route::get('/romans', [BookAdminController::class, 'index'])->name('books.index');
        Route::get('/romans/creer', [BookAdminController::class, 'create'])->name('books.create');
        Route::post('/romans', [BookAdminController::class, 'store'])->name('books.store');
        Route::get('/romans/{book}/modifier', [BookAdminController::class, 'edit'])->name('books.edit');
        Route::put('/romans/{book}', [BookAdminController::class, 'update'])->name('books.update');
        Route::delete('/romans/{book}', [BookAdminController::class, 'destroy'])->name('books.destroy');

        Route::get('/commandes', [OrderAdminController::class, 'index'])->name('orders.index');
        Route::post('/commandes/{order}/action', [OrderAdminController::class, 'applyAction'])->name('orders.action');
        Route::get('/commandes/{order}/expedier', [OrderAdminController::class, 'showExpedier'])->name('orders.expedier.show');
        Route::post('/commandes/{order}/expedier', [OrderAdminController::class, 'expedier'])->name('orders.expedier');
        Route::get('/commandes/{order}/facture', [OrderAdminController::class, 'invoice'])->name('orders.invoice');
        Route::post('/commandes/{order}/disparu', [OrderAdminController::class, 'reportLostParcel'])->name('orders.lost-parcel');
        Route::post('/commandes/{order}/indemnisation', [OrderAdminController::class, 'recordCompensation'])->name('orders.compensation');

        Route::get('/commandes-hors-site', [OffsiteOrderAdminController::class, 'index'])->name('offsite-orders.index');
        Route::get('/commandes-hors-site/creer', [OffsiteOrderAdminController::class, 'create'])->name('offsite-orders.create');
        Route::post('/commandes-hors-site', [OffsiteOrderAdminController::class, 'store'])->name('offsite-orders.store');
        Route::get('/commandes-hors-site/{offsiteOrder}/modifier', [OffsiteOrderAdminController::class, 'edit'])->name('offsite-orders.edit');
        Route::put('/commandes-hors-site/{offsiteOrder}', [OffsiteOrderAdminController::class, 'update'])->name('offsite-orders.update');
        Route::delete('/commandes-hors-site/{offsiteOrder}', [OffsiteOrderAdminController::class, 'destroy'])->name('offsite-orders.destroy');
        Route::get('/commandes-hors-site/{offsiteOrder}/rattacher', [OffsiteOrderAdminController::class, 'showLink'])->name('offsite-orders.link.show');
        Route::post('/commandes-hors-site/{offsiteOrder}/rattacher', [OffsiteOrderAdminController::class, 'link'])->name('offsite-orders.link');
        Route::get('/commandes-hors-site/{offsiteOrder}/facture', [OffsiteOrderAdminController::class, 'invoice'])->name('offsite-orders.invoice');

        Route::get('/sendcloud-diagnostic', [SendCloudDiagnosticController::class, 'index'])->name('sendcloud.diagnostic');
        Route::post('/sendcloud-diagnostic', [SendCloudDiagnosticController::class, 'shippingOptions'])->name('sendcloud.diagnostic.options');
        Route::post('/sendcloud-diagnostic/point-relais', [SendCloudDiagnosticController::class, 'servicePoint'])->name('sendcloud.diagnostic.service-point');
        Route::post('/sendcloud-diagnostic/points-proches', [SendCloudDiagnosticController::class, 'nearbyServicePoints'])->name('sendcloud.diagnostic.nearby');

        Route::get('/avis', [ReviewAdminController::class, 'index'])->name('reviews.index');
        Route::post('/avis/{review}/publier', [ReviewAdminController::class, 'publish'])->name('reviews.publish');
        Route::delete('/avis/{review}', [ReviewAdminController::class, 'destroy'])->name('reviews.destroy');

        Route::get('/clients', [ClientAdminController::class, 'index'])->name('clients.index');
        Route::get('/clients/{user}', [ClientAdminController::class, 'show'])->name('clients.show');
        Route::post('/clients/{user}/code-promo', [ClientAdminController::class, 'assignPromoCode'])->name('clients.promo.assign');
        Route::get('/clients/{user}/export', [ClientAdminController::class, 'export'])->name('clients.export');
        Route::delete('/clients/{user}', [ClientAdminController::class, 'destroy'])->name('clients.destroy');

        Route::get('/connexions', [LoginLogAdminController::class, 'index'])->name('connexions.index');

        Route::get('/blog', [BlogPostAdminController::class, 'index'])->name('blog.index');
        Route::get('/blog/{blogPost}/apercu', [BlogPostAdminController::class, 'preview'])->name('blog.preview');
        Route::get('/blog/creer', [BlogPostAdminController::class, 'create'])->name('blog.create');
        Route::post('/blog', [BlogPostAdminController::class, 'store'])->name('blog.store');
        Route::get('/blog/{blogPost}/modifier', [BlogPostAdminController::class, 'edit'])->name('blog.edit');
        Route::put('/blog/{blogPost}', [BlogPostAdminController::class, 'update'])->name('blog.update');
        Route::delete('/blog/{blogPost}', [BlogPostAdminController::class, 'destroy'])->name('blog.destroy');

        Route::get('/blog-commentaires', [BlogCommentAdminController::class, 'index'])->name('blog.comments');
        Route::post('/blog-commentaires/{blogComment}/valider', [BlogCommentAdminController::class, 'approve'])->name('blog.comments.approve');
        Route::post('/blog-commentaires/{blogComment}/masquer', [BlogCommentAdminController::class, 'hide'])->name('blog.comments.hide');
        Route::delete('/blog-commentaires/{blogComment}', [BlogCommentAdminController::class, 'destroy'])->name('blog.comments.destroy');

        Route::get('/mediatheque', [MediaLibraryController::class, 'index'])->name('mediatheque.index');
        Route::post('/mediatheque', [MediaLibraryController::class, 'store'])->name('mediatheque.store');
        Route::put('/mediatheque/{item}', [MediaLibraryController::class, 'update'])->name('mediatheque.update');
        Route::delete('/mediatheque/{item}', [MediaLibraryController::class, 'destroy'])->name('mediatheque.destroy');
        Route::post('/mediatheque/dossiers', [MediaLibraryController::class, 'storeFolder'])->name('mediatheque.dossiers.store');
        Route::delete('/mediatheque/dossiers/{folder}', [MediaLibraryController::class, 'destroyFolder'])->name('mediatheque.dossiers.destroy');
    });
});
