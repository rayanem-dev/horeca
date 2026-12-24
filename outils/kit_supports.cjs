/**
 * kit_supports.cjs — e-mails HTML, flyer A5 recto-verso et dépliant A4 à deux plis (FR / EN / AR) avec l'adresse définitive et le QR code.
 *   NODE_PATH=$(npm root -g) node outils/kit_supports.cjs      → manuel/kit_commercial/
 * Adresse : https://horeca.jawladev.com/ · essai gratuit : https://jawladev.com/#horeca/essai (QR code). La démonstration (demo / demo) n'est jamais écrite dans les supports.
 */
const fs = require('fs'), path = require('path'), K = require('./kit_commun.cjs');
const { chromium } = require('playwright');
const ROOT = path.resolve(__dirname, '..'), OUT = path.join(ROOT, 'manuel', 'kit_commercial'), IMG = path.join(ROOT, 'manuel', 'img_tamwin');
const FONTS = 'file://' + path.join(ROOT, 'php_port', 'assets', 'fonts') + '/';
let CUR = 'fr'; // captures dans la langue du support (manuel/img_tamwin, img_tamwin_en, img_tamwin_ar) ; repli sur le français
const b64 = f => { let p = path.join(CUR === 'fr' ? IMG : IMG + '_' + CUR, f + '.png'); if (!fs.existsSync(p)) p = path.join(IMG, f + '.png'); return 'data:image/png;base64,' + fs.readFileSync(p).toString('base64'); };
const QR = K.qrData();
const LOGO = 'data:image/png;base64,' + fs.readFileSync(path.join(OUT, 'logo_tamwin.png')).toString('base64');   // logo Tamwin (emblème + nom) sur plaque blanche
const PLAQUE = '<div style="display:inline-block;background:#fff;border-radius:10px;padding:6px 10px;margin-bottom:10px"><img src="' + LOGO + '" style="height:54px;display:block"></div><br>';
const L = {
  fr: { dir: 'ltr', lang: 'fr', produit: 'Tamwin · تموين',
    accroche: 'Catering & restauration : zéro gaspillage, 100 % visibilité.', sous: 'De la commande au repas facturé : stock, menus, coûts, caisse, qualité et rapports.',
    pts: ['Commande en un clic depuis le stock', 'Recettes, menus et coût par personne', 'Attachements clients signés, base de la facturation', 'Caisse des sites tracée, du besoin à la clôture', 'Incidents, pertes et rapport quotidien', '20 rapports PDF et Excel'],
    atouts: ['Rien à installer : navigateur ou application sur le téléphone', 'Français, anglais, arabe — vos couleurs, votre logo, votre devise', 'Chacun ne voit que ce qui le concerne', 'Mise en service en une journée, avec assistant pas à pas', 'Signature électronique nominative, sceau vérifiable sur chaque PDF'],
    essai: 'Essai gratuit', essai2: 'Scannez le QR code ou ouvrez l\'adresse, remplissez le court formulaire : vous recevez aussitôt le lien de la démonstration (données fictives).',
    contact: 'Contact', atoutsT: 'Les atouts', pour: 'Pour qui ?', pourT: 'Restaurateurs, traiteurs, cuisines centrales, hôtels et collectivités qui gèrent plusieurs sites.', modules: 'Les modules', col1: 'Commandes et stock', col2: 'Cuisine et coûts', col3: 'Qualité et pilotage',
    c1: ['Commande du site calculée depuis le stock, les menus et les livraisons en route', 'Validation, expédition et réception contrôlée', 'Stock central, stock des sites et stock global', 'Bons de commande, paiements, dettes'],
    c2: ['Recettes avec coût par personne', 'Menus du jour et bons de sortie automatiques', 'Prix de revient journalier comparé à l\'objectif', 'Attachements client jour et mois signés'],
    c3: ['Incidents et réclamations avec actions correctives', 'Pertes et gaspillage chiffrés', 'Rapport quotidien de chaque base', 'Tableau de bord par profil, jauges vert / orange / rouge'],
    copy: K.COPYRIGHT },
  en: { dir: 'ltr', lang: 'en', produit: 'Tamwin · تموين',
    accroche: 'Catering & restaurant management: zero waste, 100% visibility.', sous: 'From the order to the invoiced meal: stock, menus, costs, petty cash, quality and reports.',
    pts: ['One-click orders from stock', 'Recipes, menus and cost per person', 'Signed client statements, the basis of invoicing', 'Site petty cash traced from request to closing', 'Incidents, losses and daily report', '20 reports in PDF and Excel'],
    atouts: ['Nothing to install: browser or phone app', 'French, English, Arabic — your colours, logo and currency', 'Everyone sees only what concerns them', 'Up and running in a day, with a step-by-step wizard', 'Named electronic signature, verifiable seal on every PDF'],
    essai: 'Free trial', essai2: 'Scan the QR code or open the address and fill in the short form: you immediately receive the link to the demo (fictional data).',
    contact: 'Contact', atoutsT: 'Strengths', pour: 'Who is it for?', pourT: 'Restaurants, caterers, central kitchens, hotels and institutions running several sites.', modules: 'Modules', col1: 'Orders and stock', col2: 'Kitchen and costs', col3: 'Quality and steering',
    c1: ['Site order calculated from stock, menus and deliveries on the way', 'Approval, shipping and checked receipt', 'Central stock, site stock and overall stock', 'Purchase orders, payments, debts'],
    c2: ['Recipes with cost per person', 'Daily menus and automatic issue notes', 'Daily cost price against the target', 'Signed daily and monthly client statements'],
    c3: ['Incidents and complaints with corrective actions', 'Losses and waste valued', 'Daily report for every site', 'Dashboard per profile, green / orange / red gauges'],
    copy: '© 2026 JawlaDev — All rights reserved' },
  ar: { dir: 'rtl', lang: 'ar', produit: 'Tamwin · تموين',
    accroche: 'التموين والمطاعم : صفر هدر ورؤية بنسبة 100%.', sous: 'من الطلبية إلى الوجبة المفوترة : المخزون، القوائم، التكاليف، الصندوق، الجودة والتقارير.',
    pts: ['طلبية بنقرة واحدة انطلاقاً من المخزون', 'وصفات وقوائم وتكلفة الفرد', 'محاضر زبائن موقّعة، أساس الفوترة', 'صندوق المواقع مُتتبَّع من الطلب إلى الإقفال', 'الحوادث والخسائر والتقرير اليومي', '20 تقريراً بصيغتي PDF وExcel'],
    atouts: ['لا شيء للتثبيت : متصفح أو تطبيق على الهاتف', 'الفرنسية والإنجليزية والعربية — بألوانكم وشعاركم وعملتكم', 'كل مستخدم يرى ما يخصه فقط', 'تشغيل في يوم واحد مع مساعد خطوة بخطوة', 'توقيع إلكتروني اسمي وختم قابل للتحقق على كل PDF'],
    essai: 'تجربة مجانية', essai2: 'امسحوا الرمز أو افتحوا العنوان واملؤوا النموذج القصير : يصلكم فورًا رابط العرض التجريبي (بيانات وهمية).',
    contact: 'للتواصل', atoutsT: 'المزايا', pour: 'لمن ؟', pourT: 'المطاعم والمتعهدون والمطابخ المركزية والفنادق والمؤسسات التي تدير عدة مواقع.', modules: 'الوحدات', col1: 'الطلبيات والمخزون', col2: 'المطبخ والتكاليف', col3: 'الجودة والقيادة',
    c1: ['طلبية الموقع محسوبة من المخزون والقوائم والتسليمات في الطريق', 'مصادقة وشحن واستلام مراقَب', 'مخزون مركزي ومخزون المواقع والمخزون الإجمالي', 'سندات الطلب والمدفوعات والديون'],
    c2: ['وصفات مع تكلفة الفرد', 'قوائم اليوم وسندات الإخراج تلقائياً', 'سعر التكلفة اليومي مقارنة بالهدف', 'محاضر الزبائن اليومية والشهرية موقّعة'],
    c3: ['الحوادث والشكاوى مع إجراءات تصحيحية', 'الخسائر والهدر بالأرقام', 'تقرير يومي لكل قاعدة', 'لوحة قيادة لكل ملف، مؤشرات أخضر / برتقالي / أحمر'],
    copy: '© 2026 JawlaDev — جميع الحقوق محفوظة' }
};
const CSS = lg => `
@font-face{font-family:Figtree;font-weight:400;src:url(${FONTS}figtree-latin-400-normal.woff2)}@font-face{font-family:Figtree;font-weight:600;src:url(${FONTS}figtree-latin-600-normal.woff2)}
@font-face{font-family:Bric;font-weight:700;src:url(${FONTS}bricolage-grotesque-latin-700-normal.woff2)}
@font-face{font-family:NotoAr;font-weight:400;src:url(${FONTS}noto-sans-arabic-arabic-400-normal.woff2)}@font-face{font-family:NotoAr;font-weight:700;src:url(${FONTS}noto-sans-arabic-arabic-700-normal.woff2)}
*{box-sizing:border-box;margin:0;padding:0}body{font-family:${lg === 'ar' ? "NotoAr" : "Figtree"},Arial,sans-serif;color:#16202b;-webkit-print-color-adjust:exact;print-color-adjust:exact}
h1,h2,h3{font-family:${lg === 'ar' ? "NotoAr" : "Bric"},Figtree,sans-serif;color:#1d4e5f}.amb{color:#f0b429}.ul{list-style:none}.ul li{padding:.12in 0;border-bottom:1px solid #e2e8ee;font-size:11pt}.ul li:before{content:'✓';color:#2a8f6f;font-weight:700;margin-inline-end:8px}`;
const page = (l, size, body, extra = '') => `<!doctype html><html lang="${l.lang}" dir="${l.dir}"><head><meta charset="utf-8"><style>@page{size:${size};margin:0}${CSS(l.lang)}${extra}</style></head><body>${body}</body></html>`;

function flyer(l) {
  const css = `.p{width:148mm;height:210mm;page-break-after:always;overflow:hidden;position:relative}.p:last-child{page-break-after:auto}
.r{background:#1d4e5f;color:#fff;padding:12mm 11mm}.r h1{color:#fff;font-size:25pt;line-height:1.15;margin:6mm 0 3mm}.r p{color:#cfe3e9;font-size:11.5pt;line-height:1.45}
.shot{margin:7mm 0;border-radius:8px;overflow:hidden;box-shadow:0 4px 18px rgba(0,0,0,.35);height:70mm}.shot img{width:100%;display:block}
.qr{position:absolute;bottom:11mm;inset-inline:11mm;display:flex;gap:6mm;align-items:center;background:#fff;color:#16202b;border-radius:10px;padding:4mm}.qr img{width:27mm;height:27mm}.qr b{font-size:12.5pt;color:#1d4e5f}.qr small{display:block;font-size:8.5pt;color:#51606e;line-height:1.35;margin-top:1mm}
.v{padding:12mm 11mm;background:#fff}.v h2{font-size:17pt;margin-bottom:3mm}.v .ul li{font-size:10.5pt;padding:2.6mm 0}.box{margin-top:6mm;background:#f3f6f8;border-radius:10px;padding:5mm}.box h3{font-size:12.5pt;margin-bottom:2mm}.ct{position:absolute;bottom:11mm;inset-inline:11mm;font-size:10.5pt;line-height:1.6}.ct b{color:#1d4e5f}.cp{font-size:7.5pt;color:#64717f;margin-top:2mm}`;
  const body = `<div class="p r">${PLAQUE}<div style="font-size:11pt;color:#f0b429;font-weight:700;letter-spacing:.04em">${l.produit}</div><h1>${l.accroche}</h1><p>${l.sous}</p>
<div class="shot"><img src="${b64('dashboard')}"></div><div class="qr"><img src="${QR}"><div><b dir="ltr">${K.ESSAI_AFF}</b><small>${l.essai2}</small></div></div></div>
<div class="p v"><h2>${l.modules}</h2><ul class="ul">${l.pts.map(x => '<li>' + x + '</li>').join('')}</ul><div class="box"><h3>${l.essai}</h3><div style="font-size:10pt;line-height:1.5">${l.essai2}</div></div>
<div class="ct"><b>${K.CONTACT.nom}</b> — ${K.CONTACT.court}<br><span dir="ltr">☎ ${K.CONTACT.tel} · ✉ ${K.CONTACT.email}</span><br><span dir="ltr">${K.URL}</span><div class="cp">${l.copy}</div></div></div>`;
  return page(l, '148mm 210mm', body, css);
}
function depliant(l) {
  const css = `.p{width:297mm;height:210mm;display:flex;page-break-after:always;overflow:hidden}.p:last-child{page-break-after:auto}.c{width:99mm;height:210mm;padding:12mm 10mm;position:relative}
.dk{background:#1d4e5f;color:#fff}.dk h1,.dk h2,.dk h3{color:#fff}.dk p{color:#cfe3e9}.lt{background:#fff}.al{background:#f3f6f8}
h1{font-size:23pt;line-height:1.15;margin:6mm 0 3mm}h2{font-size:15pt;margin-bottom:3mm}p{font-size:10.5pt;line-height:1.5}.shot{margin-top:6mm;border-radius:8px;overflow:hidden;box-shadow:0 3px 12px rgba(0,0,0,.25);height:62mm}.shot img{width:100%;display:block}
.ul li{font-size:10pt;padding:2.4mm 0}.qrb{text-align:center;margin-top:8mm}.qrb img{width:48mm;height:48mm;background:#fff;padding:2mm;border-radius:8px}.qrb b{display:block;font-size:13pt;margin-top:3mm;color:#f0b429}`;
  const ext = `<div class="p"><div class="c al"><h2>${l.pour}</h2><p>${l.pourT}</p><h2 style="margin-top:7mm">${l.atoutsT}</h2><ul class="ul">${l.atouts.map(x => '<li>' + x + '</li>').join('')}</ul></div>
<div class="c dk"><h2>${l.essai}</h2><p>${l.essai2}</p><div class="qrb"><img src="${QR}"><b dir="ltr">${K.ESSAI_AFF}</b></div><p style="margin-top:8mm"><b>${K.CONTACT.nom}</b> — ${K.CONTACT.court}<br><span dir="ltr">☎ ${K.CONTACT.tel}<br>✉ ${K.CONTACT.email}</span></p><p style="position:absolute;bottom:8mm;font-size:7.5pt">${l.copy}</p></div>
<div class="c dk" style="background:#163b48">${PLAQUE}<div style="font-size:11pt;color:#f0b429;font-weight:700">${l.produit}</div><h1>${l.accroche}</h1><p>${l.sous}</p><div class="shot"><img src="${b64('dashboard')}"></div></div></div>`;
  const col = (cls, t, items, shot) => `<div class="c ${cls}"><h2>${t}</h2><ul class="ul">${items.map(x => '<li>' + x + '</li>').join('')}</ul><div class="shot"><img src="${b64(shot)}"></div></div>`;
  const int = `<div class="p">${col('lt', l.col1, l.c1, 'traitement-commandes')}${col('al', l.col2, l.c2, 'recettes')}${col('lt', l.col3, l.c3, 'rapport-quotidien-direction')}</div>`;
  return page(l, '297mm 210mm', ext + int, css);
}

// ───────── E-mails ─────────
const SIG = (l) => `<p style="margin-top:22px">${l.lang === 'ar' ? 'مع أطيب التحيات' : l.lang === 'en' ? 'Kind regards' : 'Cordialement'},<br><b>${K.CONTACT.nom}</b> — ${K.CONTACT.court}<br><span dir="ltr">☎ ${K.CONTACT.tel} · ✉ ${K.CONTACT.email}</span></p>`;
const E = {
  fr: { h: 'E-mails de présentation', note: 'Pièces jointes conseillées : la présentation (PPT), le manuel PDF et la vidéo. Remplacer [Prénom].',
    mails: [
      { t: '1. Premier contact', o: 'Tous vos sites de restauration pilotés depuis un seul outil', b: ['Bonjour [Prénom],', 'Gérer plusieurs sites de restauration, c\'est souvent des papiers, des fichiers Excel différents sur chaque site, et personne qui voit le total en temps réel.', 'Je vous présente une application qui réunit tout, de la commande au repas facturé :', 'UL:Commande en un clic depuis le stock|Recettes, menus et coût par personne|Attachements clients signés, base de votre facturation|Caisse de site tracée du besoin à la clôture|Qualité : incidents, pertes, rapport quotidien|20 rapports en PDF et Excel, en français, anglais et arabe', 'Rien à installer : elle s\'ouvre dans le navigateur et s\'ajoute au téléphone comme une application.', 'TRY', 'Quand êtes-vous disponible cette semaine pour une démonstration de 30 minutes avec vos produits et vos sites ?'] },
      { t: '2. Version direction (chiffres et maîtrise)', o: 'Voir le coût et l\'activité de tous vos sites, chaque jour', b: ['Bonjour [Prénom],', 'Ce que la direction attend : savoir, sans relancer personne, ce que chaque site a coûté, consommé et livré.', 'UL:Prix de revient journalier comparé à votre objectif, par site|Dettes fournisseurs, paiements et engagements en un coup d\'œil|Tableau de bord par profil : vous voyez tout, chaque responsable voit les siens|Gaspillage chiffré et incidents suivis jusqu\'à l\'action corrective|Signature électronique nominative sur chaque document', 'TRY', 'Je peux vous le présenter en visio en 30 minutes.'] },
      { t: '3. Relance', o: 'Avez-vous pu regarder la démonstration ?', b: ['Bonjour [Prénom],', 'Je me permets de revenir vers vous : la démonstration en ligne est accessible après une courte inscription, avec des données fictives.', 'TRY', 'Je reste disponible pour un échange de 20 minutes et pour adapter l\'application à vos sites, vos produits et vos rôles.'] },
      { t: '4. Message court (WhatsApp / SMS)', o: '', b: ['MSG:Bonjour [Prénom], je propose une application de gestion pour la restauration multi-sites (commandes depuis le stock, menus, coûts, caisse, rapports ; FR / EN / AR). Essai gratuit : ' + K.ESSAI + ' (inscription en une minute, lien de la démonstration reçu aussitôt). Une démo de 20 min cette semaine ? — ' + K.CONTACT.court] }
    ], try: ['Essayez-la gratuitement', 'Ouvrez l\'adresse et remplissez le court formulaire : vous recevez aussitôt le lien de la démonstration (données fictives).'] },
  en: { h: 'Presentation e-mails', note: 'Suggested attachments: the presentation (PPT), the PDF manual and the video. Replace [First name].',
    mails: [
      { t: '1. First contact', o: 'All your catering sites run from a single tool', b: ['Hello [First name],', 'Running several catering sites often means paper, a different Excel file on each site, and nobody seeing the total in real time.', 'I would like to show you an application that brings it all together, from the order to the invoiced meal:', 'UL:One-click orders from stock|Recipes, menus and cost per person|Signed client statements, the basis of your invoicing|Site petty cash traced from request to closing|Quality: incidents, losses, daily report|20 reports in PDF and Excel, in French, English and Arabic', 'Nothing to install: it opens in the browser and can be added to your phone like an app.', 'TRY', 'When are you available this week for a 30-minute demo with your products and sites?'] },
      { t: '2. Management version (figures and control)', o: 'See the cost and activity of all your sites, every day', b: ['Hello [First name],', 'What management expects: to know, without chasing anyone, what each site cost, consumed and delivered.', 'UL:Daily cost price against your target, per site|Supplier debts, payments and commitments at a glance|Dashboard per profile: you see everything, each manager sees their own sites|Waste valued and incidents followed up to the corrective action|Named electronic signature on every document', 'TRY', 'I can present it by video call in 30 minutes.'] },
      { t: '3. Follow-up', o: 'Did you get a chance to look at the demo?', b: ['Hello [First name],', 'Just following up: the online demo is available after a short sign-up, with fictional data.', 'TRY', 'I remain available for a 20-minute chat and to adapt the application to your sites, products and roles.'] },
      { t: '4. Short message (WhatsApp / SMS)', o: '', b: ['MSG:Hello [First name], I offer a management application for multi-site catering (orders from stock, menus, costs, petty cash, reports; FR / EN / AR). Free trial: ' + K.ESSAI + ' (sign up in a minute, you receive the demo link right away). A 20-min demo this week? — ' + K.CONTACT.court] }
    ], try: ['Try it for free', 'Open the address and fill in the short form: you immediately receive the link to the demo (fictional data).'] },
  ar: { h: 'رسائل التقديم', note: 'مرفقات مقترحة : العرض التقديمي (PPT) والدليل PDF والفيديو. استبدلوا [الاسم].',
    mails: [
      { t: '1. أول اتصال', o: 'جميع مواقع التموين لديكم تُدار من أداة واحدة', b: ['السلام عليكم [الاسم]،', 'إدارة عدة مواقع تموين تعني غالباً أوراقاً وملفات Excel مختلفة في كل موقع، ولا أحد يرى المجموع لحظة بلحظة.', 'أقدّم لكم تطبيقاً يجمع كل شيء، من الطلبية إلى الوجبة المفوترة :', 'UL:طلبية بنقرة واحدة انطلاقاً من المخزون|وصفات وقوائم وتكلفة الفرد|محاضر زبائن موقّعة، أساس الفوترة|صندوق الموقع مُتتبَّع من الطلب إلى الإقفال|الجودة : الحوادث والخسائر والتقرير اليومي|20 تقريراً بصيغتي PDF وExcel بالفرنسية والإنجليزية والعربية', 'لا شيء للتثبيت : يعمل في المتصفح ويُضاف إلى الهاتف كأي تطبيق.', 'TRY', 'متى تناسبكم هذا الأسبوع حصة عرض من 30 دقيقة بمنتجاتكم ومواقعكم ؟'] },
      { t: '2. نسخة الإدارة (الأرقام والتحكم)', o: 'اطّلعوا يومياً على تكلفة ونشاط جميع مواقعكم', b: ['السلام عليكم [الاسم]،', 'ما تنتظره الإدارة : معرفة ما كلّفه كل موقع واستهلكه وتسلّمه دون الحاجة إلى المتابعة.', 'UL:سعر التكلفة اليومي مقارنة بهدفكم، لكل موقع|ديون الموردين والمدفوعات والالتزامات في لمحة|لوحة قيادة لكل ملف : أنتم ترون كل شيء وكل مسؤول يرى مواقعه|الهدر بالأرقام والحوادث متابَعة حتى الإجراء التصحيحي|توقيع إلكتروني اسمي على كل وثيقة', 'TRY', 'يمكنني عرضه عليكم عن بعد في 30 دقيقة.'] },
      { t: '3. تذكير', o: 'هل تمكنتم من الاطلاع على العرض التجريبي ؟', b: ['السلام عليكم [الاسم]،', 'أعود إليكم : العرض التجريبي متاح بعد تسجيل قصير، ببيانات وهمية.', 'TRY', 'أنا رهن إشارتكم لحديث من 20 دقيقة ولتكييف التطبيق مع مواقعكم ومنتجاتكم وأدواركم.'] },
      { t: '4. رسالة قصيرة (واتساب / SMS)', o: '', b: ['MSG:السلام عليكم [الاسم]، أقترح تطبيقاً لإدارة التموين متعدد المواقع (طلبيات من المخزون، قوائم، تكاليف، صندوق، تقارير ؛ عربي / فرنسي / إنجليزي). تجربة مجانية : ' + K.ESSAI + ' (تسجيل في دقيقة ويصلكم رابط العرض التجريبي فورًا). عرض من 20 دقيقة هذا الأسبوع ؟ — ' + K.CONTACT.court] }
    ], try: ['جرّبوه مجانًا', 'افتحوا العنوان واملؤوا النموذج القصير : يصلكم فورًا رابط العرض التجريبي (بيانات وهمية).'] }
};
function emails(code) {
  const l = L[code], e = E[code];
  const blk = (m) => `<section style="max-width:640px;margin:0 auto 36px;border:1px solid #d9e0e7;border-radius:12px;overflow:hidden;background:#fff"><div style="background:#1d4e5f;color:#fff;padding:14px 20px;font:700 16px/1.3 Arial,sans-serif">${m.t}</div><div style="padding:22px 24px;font:15px/1.6 Arial,sans-serif;color:#16202b">${m.o ? '<p style="color:#64717f;font-size:13px">' + (code === 'ar' ? 'الموضوع' : code === 'en' ? 'Subject' : 'Objet') + ' : <b style="color:#16202b">' + m.o + '</b></p>' : ''}${m.b.map(x => {
    if (x.startsWith('UL:')) return '<ul style="margin:10px 0 14px;padding-inline-start:22px">' + x.slice(3).split('|').map(i => '<li style="margin:5px 0">' + i + '</li>').join('') + '</ul>';
    if (x === 'TRY') return `<div style="background:#f3f6f8;border-radius:10px;padding:14px 18px;margin:14px 0"><b style="color:#1d4e5f">${e.try[0]}</b><br>${e.try[1]}<br><a href="${K.ESSAI}" style="display:inline-block;margin-top:10px;background:#f0b429;color:#16202b;text-decoration:none;font-weight:700;padding:10px 18px;border-radius:8px" dir="ltr">${K.ESSAI_AFF}</a></div>`;
    if (x.startsWith('MSG:')) return '<p style="background:#e9f6ef;border-radius:10px;padding:14px 16px;white-space:pre-wrap">' + x.slice(4) + '</p>';
    return '<p style="margin:10px 0">' + x + '</p>'; }).join('')}${m.o ? SIG(l) : ''}</div></section>`;
  return `<!doctype html><html lang="${l.lang}" dir="${l.dir}"><head><meta charset="utf-8"><title>${e.h}</title></head><body style="background:#f3f6f8;padding:28px 14px;margin:0"><div style="max-width:640px;margin:0 auto 24px;font:14px Arial,sans-serif;color:#51606e"><h1 style="font:700 22px Arial,sans-serif;color:#1d4e5f;margin:0 0 6px">${e.h} — ${l.produit}</h1>${e.note}<br>${K.COPYRIGHT.replace('2026 JawlaDev — Tous droits réservés', '2026 JawlaDev')}</div>${e.mails.map(blk).join('')}</body></html>`;
}

(async () => {
  fs.mkdirSync(OUT, { recursive: true });
  const br = await chromium.launch(); const ctx = await br.newContext(); const pg = await ctx.newPage();
  for (const code of ['fr', 'en', 'ar']) {
    const l = L[code]; CUR = code;
    fs.writeFileSync(path.join(OUT, 'Emails_' + code.toUpperCase() + '.html'), emails(code));
    for (const [nom, html, size] of [['Flyer_A5_recto_verso', flyer(l), { width: '148mm', height: '210mm' }], ['Depliant_A4_deux_plis', depliant(l), { width: '297mm', height: '210mm' }]]) {
      const f = path.join(OUT, '_tmp.html'); fs.writeFileSync(f, html); await pg.goto('file://' + f); await pg.waitForTimeout(600);
      await pg.pdf({ path: path.join(OUT, nom + '_' + code.toUpperCase() + '.pdf'), ...size, printBackground: true, preferCSSPageSize: true }); fs.rmSync(f);
    }
  }
  await br.close(); console.log('kit écrit dans', OUT);
})().catch(e => { console.error(e); process.exit(1); });
