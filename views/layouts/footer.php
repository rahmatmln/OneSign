                </div>
            </div>
        </main>

        <!-- Stitch Institutional Footer -->
        <footer class="bg-surface-container-lowest border-t border-outline-variant/20 py-4 px-margin text-xs text-secondary mt-auto">
            <div class="max-w-[1600px] mx-auto flex items-center justify-center gap-2 text-center">
                <span class="font-bold text-on-surface">OneSign</span>
                <span class="text-outline-variant">•</span>
                <span>Jurusan Teknik Informatika dan Komputer - Politeknik Negeri Jakarta</span>
            </div>
        </footer>

    </div>

    <?php if (!empty($includePdfPreview)): ?>
        <?php require_once __DIR__ . '/pdf_preview_modal.php'; ?>
    <?php endif; ?>

    <?php if (!empty($includeTablePagination)): ?>
        <?php require_once __DIR__ . '/table_pagination.php'; ?>
    <?php endif; ?>

</body>
</html>
