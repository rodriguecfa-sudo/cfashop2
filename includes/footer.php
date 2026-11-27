<footer class="bg-blue-100 border-t mt-10">
    <div class="max-w-7xl mx-auto px-4 py-12 text-gray-600">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-12">
            <div>
                <h3 class="text-lg font-bold mb-6 italic text-black">CFA SHOP</h3>
                <p class="text-sm"><?= t('footer_desc') ?></p>
                <div class="flex space-x-4 mt-6">
                    <a href="https://www.instagram.com/rodrigue_tatsinkounde" target="_blank" rel="noopener" class="text-gray-400 hover:text-black" aria-label="Instagram"><i class="fa-brands fa-instagram text-xl"></i></a>
                    <a href="https://www.facebook.com/Rodrigue_cfa" target="_blank" rel="noopener" class="text-gray-400 hover:text-black" aria-label="Facebook"><i class="fa-brands fa-facebook text-xl"></i></a>
                    <a href="https://wa.me/<?= WHATSAPP_NUM ?>" target="_blank" rel="noopener" class="text-gray-400 hover:text-black" aria-label="WhatsApp"><i class="fa-brands fa-whatsapp text-xl"></i></a>
                    <a href="https://www.tiktok.com/@rodrigue370" target="_blank" rel="noopener" class="text-gray-400 hover:text-black" aria-label="TikTok"><i class="fa-brands fa-tiktok text-xl"></i></a>
                </div>
            </div>
            <div>
                <h4 class="font-bold mb-6 uppercase text-sm text-black"><?= t('footer_boutique') ?></h4>
                <ul class="space-y-4 text-sm">
                    <li><a href="<?= filtrerLien('homme.php') ?>"><?= t('cat_homme') ?></a></li>
                    <li><a href="<?= filtrerLien('femme.php') ?>"><?= t('cat_femme') ?></a></li>
                    <li><a href="<?= filtrerLien('enfant.php') ?>"><?= t('cat_enfants') ?></a></li>
                    <li><a href="<?= filtrerLien('accessoires.php') ?>"><?= t('cat_accessoires') ?></a></li>
                </ul>
            </div>
            <div>
                <h4 class="font-bold mb-6 uppercase text-sm text-black"><?= t('footer_support') ?></h4>
                <ul class="space-y-4 text-sm text-gray-600">
                    <li><a href="<?= filtrerLien('mes_commandes.php') ?>" class="hover:text-black"><?= t('suivi_commande') ?></a></li>
                    <li><a href="info.php?p=livraison" class="hover:text-black"><?= t('livraison_retours') ?></a></li>
                    <li><a href="info.php?p=tailles" class="hover:text-black"><?= t('guide_tailles') ?></a></li>
                    <li><a href="contact.php" class="hover:text-black"><?= t('contact') ?></a></li>
                </ul>
            </div>
            <div>
                <h4 class="font-bold mb-6 uppercase text-sm text-black"><?= t('mon_compte') ?></h4>
                <?php if (!empty($_SESSION['client_id'])): ?>
                    <p class="text-xs text-gray-700 mb-2"><?= t('connecte_en_tant_que') ?> <strong><?= e($_SESSION['client_nom'] ?? '') ?></strong></p>
                    <a href="deconnexion.php" class="bg-red-600 text-white px-4 py-2 text-xs font-bold uppercase tracking-widest inline-block shadow"><?= t('deconnexion') ?></a>
                <?php else: ?>
                    <a href="connexion.php" class="bg-black text-white px-4 py-2 text-xs font-bold uppercase tracking-widest inline-block shadow"><?= t('connexion') ?></a>
                <?php endif; ?>
            </div>
        </div>
        <div class="border-t mt-12 pt-8 flex flex-col md:flex-row justify-between items-center text-xs text-black">
            <p>© <?= date('Y') ?> CFA SHOP. <?= t('droits_reserves') ?></p>
            <div class="mt-4 md:mt-0 flex flex-wrap items-center justify-center gap-x-5 gap-y-1">
                <a href="info.php?p=cgv" class="hover:underline"><?= t('footer_cgv') ?></a>
                <a href="info.php?p=confidentialite" class="hover:underline"><?= t('footer_privacy') ?></a>
                <span class="italic"><?= t('paiement_secu') ?></span>
            </div>
        </div>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
