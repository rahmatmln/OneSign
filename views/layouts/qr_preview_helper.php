<script>
window.computeOneSignQrRect = function (posX, posY, boxW, boxH, pageW, pageH) {
    if (!pageW || !pageH) return null;

    const safeX = Math.max(10, Math.min(posX, pageW - boxW - 10));
    const safeY = Math.max(10, Math.min(posY, pageH - boxH - 10));
    const scaleFactor = boxW / 170.0;
    const sigHeight = boxH * 0.58;
    const lineY = safeY + sigHeight + (2 * scaleFactor);
    const sigTopY = safeY;
    const sigBottomY = lineY + (18 * scaleFactor);
    const sigTotalHeight = sigBottomY - sigTopY;

    const pad = 2 * scaleFactor;
    const labelH = 6 * scaleFactor;
    const sepGap = 1.5 * scaleFactor;
    let cardH = sigTotalHeight - (1.0 * scaleFactor);
    const availableQrSize = cardH - (2 * pad) - sepGap - labelH;
    let qrImgSize = availableQrSize;
    if (availableQrSize < 24) {
        qrImgSize = 24;
        cardH = qrImgSize + (2 * pad) + sepGap + labelH;
    }
    const cardW = qrImgSize + (2 * pad);
    const qrGap = 6 * scaleFactor;

    let qrX = safeX + boxW + qrGap;
    let qrY = sigTopY + (0.5 * scaleFactor);

    if (qrX + cardW > pageW - 10) {
        if (safeX - cardW - qrGap >= 10) {
            qrX = safeX - cardW - qrGap;
        } else {
            qrX = Math.max(10, Math.min(safeX + ((boxW - cardW) / 2), pageW - cardW - 10));
            qrY = (sigBottomY + qrGap + cardH <= pageH - 10)
                ? sigBottomY + qrGap
                : Math.max(10, safeY - cardH - qrGap);
        }
    }
    qrY = Math.max(10, Math.min(qrY, pageH - cardH - 10));

    return { left: qrX, top: qrY, width: cardW, height: cardH };
};
</script>
