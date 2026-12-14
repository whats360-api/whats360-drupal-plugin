# Drupal Answers (StackExchange) — نص جاهز

**الحالة:** الموقع بيرجع "Too many requests" على IP المشترك عند التسجيل. النص جاهز للإجابة أول ما الحساب يفتح.
**قاعدة مهمة:** في StackExchange ممنوع الترويج. الإجابة تكون تقنية بحتة، والروابط تكون للمصدر/الكود فقط، ومفيش سعر ولا رقم بيزنس في أي إجابة.

## إجابة جاهزة لسؤال من نوع "How do I send WhatsApp messages when a Commerce order is placed?"

الحل الأنضف إنك متبعتش من داخل الـorder event subscriber. الحفظ بيحصل داخل transaction، والـAPI نداء شبكة مش تحت سيطرتك، فأي timeout بيأثر على الشيك أوت.

الطريقة اللي بتشتغل:
1. في الـsubscriber سجّل صف في طابور (أو استخدم `queue_factory`) وارجع فورًا.
2. QueueWorker بيسحب الصف ويبعت. قبل الإرسال اعمل claim ذري:
   `UPDATE ... SET status='sending' WHERE id=:id AND status='queued'` وشوف عدد الصفوف اللي اتأثرت — لو صفر يبقى حد تاني ماسك الصف.
3. ضيف بصمة (order id + event + status + recipient) وامنع أي بصمة اتبعتت قبل كده.
4. صنّف الأخطاء قبل ما تعيد المحاولة: 429 و5xx تتكرر، و400/401/403/404/422 لأ، والـtimeout يتسجل unknown بدل إعادة إرسال ممكن تطلع مكررة.

مثال كامل لتنفيذ الكلام ده على Drupal Commerce موجود في موديول مفتوح المصدر: https://github.com/whats360-api/whats360-drupal-plugin (ملفات `src/Plugin/QueueWorker/SendWorker.php` و`src/Service/SendService.php`). لو مش عايز تعتمد على موديول، نفس التسلسل ينفع تكتبه في موديول خاص بك في 200 سطر.
