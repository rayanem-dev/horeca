/**
 * video_en_ligne.cjs — film de démonstration (≈ 1 min) enregistré sur l'application EN LIGNE, sous-titré en FR / EN / AR.
 *   NODE_PATH=$(npm root -g) node outils/video_en_ligne.cjs [https://horeca.jawladev.com/]  → manuel/Video_Guide_Horeca_FR|EN|AR.webm
 * Les sous-titres apparaissent après l'ouverture de chaque écran. Format .webm (pas d'encodeur mp4 dans l'environnement).
 */
const fs = require('fs'), path = require('path'), K = require('./kit_commun.cjs');
const { chromium } = require('playwright');
const BASE = process.argv[2] || K.URL, ROOT = path.resolve(__dirname, '..');
const T = {
  fr: ['Gestion de restauration multi-sites — visite guidée', 'Responsable de site : chaque profil arrive sur ses propres chiffres et ses points à traiter', 'Commander : l\'application propose la commande depuis le stock', 'Menus du jour et bons de sortie calculés depuis les recettes', 'Attachements signés par le client : la base de la facturation', 'Caisse du site : chaque dépense est tracée et entre en stock', 'Signature électronique : chacun signe avec son propre compte', 'Direction des opérations : 20 rapports en PDF et Excel', 'Direction générale : le tableau de bord de toute l\'entreprise', 'Essayez gratuitement', 'inscription en une minute', '© 2026 JawlaDev — Tous droits réservés'],
  en: ['Multi-site catering management — guided tour', 'Site manager: every profile lands on its own figures and tasks', 'Ordering: the application proposes the order from stock', 'Daily menus and issue notes calculated from the recipes', 'Statements signed by the client: the basis of invoicing', 'Site petty cash: every expense is traced and enters stock', 'Electronic signature: everyone signs with their own account', 'Operations management: 20 reports in PDF and Excel', 'General management: the dashboard of the whole company', 'Try it free', 'sign up in one minute', '© 2026 JawlaDev — All rights reserved'],
  ar: ['إدارة التموين والمطاعم متعددة المواقع — جولة إرشادية', 'مسؤول الموقع : كل ملف يصل إلى أرقامه ومهامه الخاصة', 'الطلبية : يقترح التطبيق الطلب انطلاقاً من المخزون', 'قوائم اليوم وسندات الإخراج محسوبة من الوصفات', 'محاضر موقّعة من الزبون : أساس الفوترة', 'صندوق الموقع : كل مصروف مُتتبَّع ويدخل المخزون', 'التوقيع الإلكتروني : كل شخص يوقّع بحسابه', 'مديرية العمليات : 20 تقريراً بصيغتي PDF وExcel', 'الإدارة العامة : لوحة قيادة المؤسسة كلها', 'جرّبوه مجاناً', 'التسجيل في دقيقة واحدة', '© 2026 JawlaDev — جميع الحقوق محفوظة']
};
const CAPT = `(function(){var d=document.getElementById('__cap');if(!d){d=document.createElement('div');d.id='__cap';d.style.cssText='position:fixed;left:50%;bottom:28px;transform:translateX(-50%);max-width:80%;background:rgba(22,32,43,.92);color:#fff;font:600 24px/1.35 Segoe UI,Arial,sans-serif;padding:14px 26px;border-radius:14px;z-index:99999;text-align:center;box-shadow:0 6px 24px rgba(0,0,0,.35)';document.body.appendChild(d);}d.textContent=window.__t;d.style.display=window.__t?'block':'none';})()`;
(async () => {
  const br = await chromium.launch();
  for (const lg of ['fr', 'en', 'ar']) {
    const t = T[lg], tmp = fs.mkdtempSync('/tmp/vid-');
    const ctx = await br.newContext({ viewport: { width: 1280, height: 720 }, recordVideo: { dir: tmp, size: { width: 1280, height: 720 } } });
    await ctx.addInitScript(l => { try { localStorage.setItem('horeca_lang', l); localStorage.setItem('pwa_invite_ferme', String(Date.now())); } catch (e) {} }, lg);
    await ctx.route('**/themedynamique.json', r => r.fulfill({ contentType: 'application/json', body: '{"actif":false}' })); // pas de décor de fête dans le film
    await ctx.addInitScript(() => { document.addEventListener('DOMContentLoaded', () => { const st = document.createElement('style'); st.textContent = '.bi-pill,.bi-tip{display:none!important}'; document.head.appendChild(st); }); });
    const page = await ctx.newPage();
    const say = async (s, ms) => { await page.evaluate(s => { window.__t = s; }, s); await page.evaluate(CAPT); await page.waitForTimeout(ms || 3200); };
    const login = async (u, pw) => { await page.evaluate(() => { try { sessionStorage.clear(); } catch (e) {} }); await page.goto(BASE + '?c=demo'); await page.waitForSelector('#lg-login'); await page.fill('#lg-login', u); await page.fill('#lg-pw', pw); await page.click('#lg-submit'); await page.waitForSelector('#content h1', { timeout: 30000 }).catch(() => {}); await page.waitForTimeout(1200); };
    const go = async (m, ms) => { await page.evaluate(() => { if (window.closeModal) closeModal(); }); await page.evaluate(m => { const b = document.querySelector('.nav-item[data-mod="' + m + '"]'); if (b) b.click(); }, m); await page.waitForSelector('#content h1', { timeout: 20000 }).catch(() => {}); await page.waitForTimeout(ms || 1400); };
    await page.goto(BASE + '?c=demo'); await page.waitForSelector('#lg-login'); await say(t[0], 3000);
    await login('demo.rb1', 'Demo@2026'); await say(t[1], 3200);
    await go('PORTAIL_COMMANDES'); await page.click('#cmd-auto').catch(() => {}); await page.waitForTimeout(1200); await say(t[2], 3200);
    await go('MENUS'); await say(t[3], 3200);
    await go('ATTACHEMENTS'); await say(t[4], 3200);
    await go('CAISSE'); await say(t[5], 3200);
    await go('INCIDENTS'); await page.click('#ic-new').catch(() => {}); await page.waitForTimeout(1200);
    await page.evaluate('document.querySelector("#modal-panel [data-esign]") && document.querySelector("#modal-panel [data-esign]").scrollIntoView()'); await say(t[6], 3200);
    await login('demo.dop', 'Demo@2026'); await go('REPORTING'); await page.click('#rp-go').catch(() => {}); await page.waitForTimeout(1200); await say(t[7], 3200);
    await login('demo', 'demo'); await say(t[8], 3200);
    await page.evaluate(([a, b, c, d, rtl]) => { document.body.innerHTML = '<div dir="' + (rtl ? 'rtl' : 'ltr') + '" style="position:fixed;inset:0;background:#1D4E5F;color:#fff;font-family:Segoe UI,Arial,sans-serif;display:flex;flex-direction:column;align-items:center;justify-content:center;text-align:center"><div style="font-size:46px;font-weight:700">' + a + '</div><div style="font-size:38px;margin-top:30px;color:#F0B429;font-weight:700" dir="ltr">' + b + '</div><div style="font-size:26px;margin-top:10px">' + c + '</div><div style="font-size:20px;margin-top:40px;color:#CFE3E9">' + d + '</div></div>'; }, [t[9], K.ESSAI_AFF, t[10], t[11], lg === 'ar']);
    await page.waitForTimeout(4500);
    const v = page.video(); await ctx.close(); const dst = path.join(ROOT, 'manuel', 'Video_Guide_Horeca_' + lg.toUpperCase() + '.webm'); fs.copyFileSync(await v.path(), dst); console.log('vidéo', dst, fs.statSync(dst).size);
  }
  await br.close();
})().catch(e => { console.error(e); process.exit(1); });
