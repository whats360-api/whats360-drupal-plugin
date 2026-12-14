# Whats360 Order Alerts — حالة التنفيذ (13 ديسمبر 2026)

**البيئة:** Drupal 11.5.0 · Commerce 3.4.0 · Key 1.23.0 · PHP 8.4.23 (بناء محمول) · SQLite.
**مفيش Tag ومفيش إصدار.**

## الفحوص (حقيقية)

| الفحص | النتيجة |
|---|---|
| PHPUnit (Unit + Kernel) | 20 اختبار · 180 تأكيد · كلهم عدّوا |
| PHPCS (Drupal + DrupalPractice) | صفر أخطاء |
| PHPStan level 5 | صفر أخطاء |
| Functional | **عدّى — 5 اختبارات** |
| CI | ملف `.github/workflows/test.yml` موجود (PHP 8.3/8.4 × Drupal ^11.5) — **أول تشغيل لسه ما اتعملش على GitHub** |
| إرسال حي بتوكن حقيقي | **عدّى — 13 ديسمبر 2026** |
| اختبار Gemini حي | مستني موافقة الخزنة |

### دليل الإرسال الحي

- الجهاز `whats360user` (متصل) · المستقبل: رقم الجهاز · الرسالة من كود الموديول (`Whats360Client::sendText`).
- **HTTP 200 · outcome=sent · معرّف الرسالة من المزوّد: `3EB0543026D96A345BE788`**.
- التوكن اتقرأ من بوابة المطوّرين واتمرر كمتغير بيئة في نفس التشغيل؛ مكانش في أي ملف ولا تقرير.

**من اللوحة:** «أضف `&sandbox=true` لأي طلب للاختبار بدون إرسال فعلي» — الباراميتر موثّق في اللوحة، مش في مرجع الـAPI العام. الموديول بيفضل يمنع محليًا.

**شكل `/instances` الحقيقي:** `{count, instances:[{id, name, channel, status, phone, auto_connect, created_at, unread_chats, unread_msgs}], success}` و`id` هو `instance_id`.

## قائمة النطاق

| # | البند | الحالة | الدليل |
|---|---|---|---|
| 1 | الاتصال والإعدادات | **خلص** | فورم + config + schema + Functional (حفظ الإعدادات + 403 بدون صلاحية) |
| 2 | إرسال نص | **خلص** | Kernel + إرسال حي بمعرّف رسالة |
| 2أ | صورة/فيديو/صوت/مستند | متعمل | — |
| 2ب | قائمة مرقّمة | متعمل | نص مرقّم عبر `send-text` (كود viasocket) |
| 2ج | مجموعة | متعمل | `@g.us` عبر `send-text` |
| 3 | الأجهزة (8) | متعمل | `/instances` اتقرأ حيًا بس |
| 4 | الحملات (9) | متعمل | — |
| 5 | الويب هوك الوارد | متعمل | — |
| 6 | القوالب والمتغيرات | **خلص** | 7 متغيرات · ar/en · قواعد العيلة · اختبارات |
| 7 | السجل | **خلص** | 5 حالات · فلاتر · احتفاظ · Kernel |
| 7أ | التقارير | جزئي | سطر إحصاء بس |
| 8 | إعادة المحاولة ومنع التكرار | **خلص** | مطالبة ذرية · 429/5xx/شبكة · unknown · Kernel |
| 9 | اختبار الإرسال | **خلص** | فورم + Functional: Sandbox بيمنع الإرسال ويقول للمستخدم |
| 9أ | الإرسال اليدوي | متعمل | — |
| 10 | الصلاحيات | **خلص** | 4 صلاحيات |
| 11 | Sandbox | **خلص** | بيمنع أي طلب HTTP · Kernel |
| 12 | تبويب AI | جزئي | إعدادات + زر + AJAX + صلاحية؛ الاختبار الحي مستني الموافقة، ومفيش اختبار وحدة لسه |
| 13 | دعم المتاجر | جزئي | Commerce مدعوم؛ التلاتة التانية موثّقين تحت |
| 14 | دليل عربي وإنجليزي | **خلص (نص)** | `docs/ar/guide.md` + `docs/en/guide.md` · سكرين شوتس من الواجهة لسه (محتاجة موقع شغال على URL عام) |
| 15 | الاختبارات والجودة | جزئي | Unit+Kernel+Functional+PHPCS+PHPStan تمام (86 اختبار · 412 تأكيد) · CI مكتوب ولسه ما اتشغّلش |

## فحص أنظمة المتاجر (قراءة كود، مش تنصيب)

| النظام | على drupal.org | الحكم | السبب من الكود |
|---|---|---|---|
| Drupal Commerce | 3.4.0 · `^10.3 \|\| ^11` · 38,753 موقع | **مدعوم ومُختبر** | كيانات + أحداث state_machine |
| Ubercart | آخر إصدار 8.x-4.0-alpha5 (2016) · No further development | **مش مدعوم** | مفيش إصدار لدروبال 11 |
| Basket (AlternativeCommerce) | 2.1.22 · `^10 \|\| ^11` · 371 | **مش مدعوم في 1.0.0** | مفيش كيان طلب ولا أحداث: الطلبات في جدول خاص (`BasketOrders`)، و`basket.module` بلا أي hook لحياة الطلب |
| Basic Cart | 8.x-8.13 · `^10 \|\| ^11` · 700 | **مش مدعوم في 1.0.0** | مفيش كيان طلب: السلة في الجلسة (`CartSession`/`CartStorage`)، والإشعار من `basic_cart_order_send_notifications()` على مصفوفة |
| WT Commerce Suite | 1.4.1 · `^11` · موقعين | **مش مدعوم** | الطلبات عُقد (`node.wt_order`) جوه `wt_simple_pay`/`wt_simple_booking`؛ مفيش كيان طلب ولا آلة حالات ولا أحداث، ومشروع من أكتوبر 2026 |

## حقائق اتأكدت من الكود والـAPI الحي

- Commerce 3.4 بيستخدم `getOrderNumber()` مش `getNumber()`.
- `commerce_order.post_transition` بيطلع بعد حفظ حقل الحالة، والانتقالات بتعتمد على الـworkflow.
- `FailedPaymentEvent::getPayment()` بترجع NULL مسموح.
- `whats360.live/developers` ورا تسجيل الدخول؛ المرجع العام مش متاح.

## حساب drupal.org (معلّق على تأكيد مجتمعي)

| الخطوة | الحالة | التفاصيل |
|---|---|---|
| إنشاء الحساب | **تم** | المستخدم أنشأه: `whats360` · `info@whats360.live` · البروفايل https://www.drupal.org/u/whats360 · uid 3874591 |
| تأكيد الإيميل | **تم** | رابط التفعيل من صندوق info@whats360.live فتح صفحة «Email address verified» |
| قبول شروط الخدمة | **تم** | `I have read and accept Drupal.org Terms of Service and Privacy Policy` محفوظ على البروفايل |
| حالة الحساب | **لسه unconfirmed** | «Your account is not yet confirmed and has some limitations» |
| إنشاء المشروع | **محجوب** | `https://www.drupal.org/project/add` → 403 Access denied |
| سلاك دروبال | **محجوب** | `drupal.slack.com/signup` مقفول على نطاقات معيّنة؛ info@whats360.live مرفوض، والصفحة بتقول اطلب دعوة من مدير الـworkspace |
| طلب تأكيد رسمي | **اتبعت** | فورم «Drupal.org support» على https://new.drupal.org/contact/drupal_org_support — رسالة قصيرة بلينك البروفايل والمستودع، والفورم رجّع للصفحة الرئيسية بعد الإرسال |

الخطوة الجاية: أول ما الحساب يتأكد → إنشاء مشروع `whats360_order_alerts` → طلب Git access → أول commit + tag 1.0.0 → التقديم للمراجعة.

## التسويق (14 ديسمبر 2026)

| القناة | الحالة | الرابط |
|---|---|---|
| Packagist | منشور | https://packagist.org/packages/whats360/whats360-order-alerts |
| dev.to | حساب + مقال منشور | https://dev.to/whats360api/whatsapp-order-alerts-for-drupal-commerce-queue-worker-atomic-claim-no-double-sends-4h4n |
| Hashnode | حساب + مقال منشور | https://whats360.hashnode.dev/whatsapp-order-alerts-the-three-failures-that-matter-once-you-send-order-events-to-customers |
| GitHub | الدليل العربي الكامل PDF (14 صفحة) | https://github.com/whats360-api/whats360-drupal-plugin/blob/main/docs/ar/whats360-order-alerts-ar.pdf |
| drupal.org | صفحة المشروع | https://www.drupal.org/project/whats360_order_alerts |
| drupal.org | إصدار 1.0.0 | https://www.drupal.org/project/whats360_order_alerts/releases/1.0.0 |
| Hashnode | مقال دروبال | https://whats360.hashnode.dev/whats360-order-alerts-whatsapp-order-messages-for-drupal-commerce |
| drupal.org | طلب إضافة الفيد لـPlanet Drupal | https://www.drupal.org/project/content/issues/3646552 |

اللي لسه محتاج المستخدم: ديسكورد (كابتشا)، فك تعطيل حساب ووردبريس، تأكيد حساب دروبال، وصندوق info@whats360.live.
