# Writes lang/<l>/t.php of Status out of one table, so that no language is ever short of a word.
import os
L = ('en', 'ar', 'de', 'es', 'fr', 'ru', 'zh')
W = {
'status': ('Status', 'الحالة', 'Status', 'Estado', 'État', 'Состояние', '状态'),
'all_up': ('Everything works', 'كل شيء يعمل', 'Alles läuft', 'Todo funciona', 'Tout fonctionne', 'Всё работает', '一切正常'),
'all_unknown': ('Some parts were not looked at for a while', 'لم تُفحص بعض الأجزاء منذ فترة', 'Manche Teile wurden eine Weile nicht geprüft', 'Algunas partes llevan un rato sin revisarse', 'Certaines parties n’ont pas été vérifiées depuis un moment', 'Некоторые части давно не проверялись', '部分项目有一段时间未检查'),
'all_work': ('Planned work is going on', 'تجري أعمال مخطط لها', 'Geplante Arbeiten laufen', 'Hay trabajos planificados en curso', 'Des travaux prévus sont en cours', 'Идут плановые работы', '正在进行计划维护'),
'all_slow': ('Something is slow', 'بعض الأجزاء بطيئة', 'Etwas ist langsam', 'Algo va lento', 'Quelque chose est lent', 'Что-то работает медленно', '部分项目运行缓慢'),
'all_down': ('Something does not work', 'بعض الأجزاء لا تعمل', 'Etwas funktioniert nicht', 'Algo no funciona', 'Quelque chose ne fonctionne pas', 'Что-то не работает', '部分项目无法使用'),
'is_up': ('Works', 'يعمل', 'Läuft', 'Funciona', 'Fonctionne', 'Работает', '正常'),
'is_unknown': ('Not known', 'غير معروف', 'Nicht bekannt', 'Se desconoce', 'Inconnu', 'Неизвестно', '未知'),
'is_work': ('Planned work', 'أعمال مخطط لها', 'Geplante Arbeiten', 'Trabajo planificado', 'Travaux prévus', 'Плановые работы', '计划维护'),
'is_slow': ('Slow', 'بطيء', 'Langsam', 'Lento', 'Lent', 'Медленно', '缓慢'),
'is_down': ('Does not work', 'لا يعمل', 'Funktioniert nicht', 'No funciona', 'Ne fonctionne pas', 'Не работает', '无法使用'),
'now_looking': ('We are looking for the reason', 'نبحث عن السبب', 'Wir suchen den Grund', 'Buscamos la causa', 'Nous cherchons la cause', 'Ищем причину', '正在查找原因'),
'now_found': ('We know the reason', 'عرفنا السبب', 'Wir kennen den Grund', 'Conocemos la causa', 'Nous connaissons la cause', 'Причина известна', '已找到原因'),
'now_watching': ('It works again, we are watching', 'عاد للعمل ونحن نراقب', 'Läuft wieder, wir beobachten', 'Funciona de nuevo, lo vigilamos', 'Ça refonctionne, nous surveillons', 'Снова работает, наблюдаем', '已恢复，正在观察'),
'now_solved': ('Solved', 'تم الحل', 'Gelöst', 'Resuelto', 'Résolu', 'Решено', '已解决'),
'now_planned': ('Planned', 'مخطط له', 'Geplant', 'Planificado', 'Prévu', 'Запланировано', '已计划'),
'now_running': ('Going on now', 'جارٍ الآن', 'Läuft gerade', 'En curso', 'En cours', 'Идёт сейчас', '进行中'),
'now_done': ('Done', 'انتهى', 'Fertig', 'Terminado', 'Terminé', 'Готово', '已完成'),
'auto': (':part does not answer', ':part لا يستجيب', ':part antwortet nicht', ':part no responde', ':part ne répond pas', ':part не отвечает', ':part 没有响应'),
'work': ('Planned work', 'أعمال مخطط لها', 'Geplante Arbeiten', 'Trabajo planificado', 'Travaux prévus', 'Плановые работы', '计划维护'),
'about': ('About: :parts', 'يتعلق بـ: :parts', 'Betrifft: :parts', 'Afecta a: :parts', 'Concerne : :parts', 'Касается: :parts', '涉及：:parts'),
'yours': ('Yours: :services', 'خدماتك: :services', 'Deine: :services', 'Tuyos: :services', 'Les tiens : :services', 'Ваши: :services', '您的服务：:services'),
'days': ('Last days', 'الأيام الأخيرة', 'Letzte Tage', 'Últimos días', 'Derniers jours', 'Последние дни', '最近几天'),
'worked': ('Worked :percent% of the time', 'عمل :percent% من الوقت', 'Lief :percent% der Zeit', 'Funcionó el :percent% del tiempo', 'A fonctionné :percent% du temps', 'Работало :percent% времени', '正常运行 :percent%'),
'nobody': ('No looks yet', 'لا فحوصات بعد', 'Noch nicht geprüft', 'Sin revisar todavía', 'Pas encore vérifié', 'Ещё не проверялось', '尚未检查'),
'ahead': ('Planned', 'مخطط له', 'Geplant', 'Planificado', 'Prévu', 'Запланировано', '计划中'),
'before': ('What was before', 'ما حدث سابقاً', 'Was vorher war', 'Lo que pasó antes', 'Ce qui s’est passé avant', 'Что было раньше', '以往记录'),
'nothing': ('Nothing happened yet.', 'لم يحدث شيء بعد.', 'Bisher ist nichts passiert.', 'Todavía no ha pasado nada.', 'Rien ne s’est encore passé.', 'Пока ничего не случилось.', '目前没有任何事件。'),
'feed': ('Follow as a feed', 'المتابعة عبر الخلاصة', 'Als Feed folgen', 'Seguir como feed', 'Suivre en flux', 'Следить через ленту', '通过订阅源关注'),
'more': ('See how it goes on', 'متابعة التفاصيل', 'Wie es weitergeht', 'Ver cómo sigue', 'Voir la suite', 'Следить дальше', '查看进展'),
'closed': ('We will be back soon', 'سنعود قريباً', 'Wir sind bald zurück', 'Volvemos pronto', 'Nous revenons bientôt', 'Мы скоро вернёмся', '我们很快回来'),
'closed_about': ('We are working on the shop. Servers keep running.', 'نعمل على المتجر. وتستمر الخوادم في العمل.', 'Wir arbeiten am Shop. Server laufen weiter.', 'Estamos trabajando en la tienda. Los servidores siguen funcionando.', 'Nous travaillons sur la boutique. Les serveurs continuent de tourner.', 'Мы работаем над магазином. Серверы продолжают работать.', '我们正在维护商店，服务器继续运行。'),
'no_orders': ('We take no orders right now. Please come back a little later.', 'لا نستقبل طلبات الآن. عد بعد قليل من فضلك.', 'Gerade nehmen wir keine Bestellungen an. Bitte komm etwas später wieder.', 'Ahora no aceptamos pedidos. Vuelve un poco más tarde, por favor.', 'Nous ne prenons pas de commandes pour l’instant. Reviens un peu plus tard.', 'Сейчас мы не принимаем заказы. Загляните немного позже.', '我们目前不接受订单，请稍后再来。'),
'until': ('Until :time', 'حتى :time', 'Bis :time', 'Hasta :time', 'Jusqu’à :time', 'До :time', '至 :time'),
'bills': ('Your bills', 'فواتيرك', 'Deine Rechnungen', 'Tus facturas', 'Tes factures', 'Ваши счета', '您的账单'),
'back': ('All parts', 'كل الأجزاء', 'Alle Teile', 'Todas las partes', 'Toutes les parties', 'Все части', '所有项目'),
'speed': ('How fast it answers', 'سرعة الاستجابة', 'Wie schnell es antwortet', 'Rapidez de respuesta', 'Vitesse de réponse', 'Скорость ответа', '响应速度'),
'span_day': ('Last 24 hours', 'آخر 24 ساعة', 'Letzte 24 Stunden', 'Últimas 24 horas', 'Dernières 24 heures', 'Последние 24 часа', '最近 24 小时'),
'span_week': ('Last 7 days', 'آخر 7 أيام', 'Letzte 7 Tage', 'Últimos 7 días', '7 derniers jours', 'Последние 7 дней', '最近 7 天'),
'span_all': ('Last 90 days', 'آخر 90 يوماً', 'Letzte 90 Tage', 'Últimos 90 días', '90 derniers jours', 'Последние 90 дней', '最近 90 天'),
'usual': ('Usually :ms ms', 'عادةً :ms ms', 'Meistens :ms ms', 'Normalmente :ms ms', 'D’habitude :ms ms', 'Обычно :ms ms', '通常 :ms ms'),
'top': ('slowest :ms ms', 'الأبطأ :ms ms', 'am langsamsten :ms ms', 'lo más lento :ms ms', 'au plus lent :ms ms', 'самый медленный :ms ms', '最慢 :ms ms'),
'last': ('Last answer', 'آخر استجابة', 'Letzte Antwort', 'Última respuesta', 'Dernière réponse', 'Последний ответ', '最近一次响应'),
'signal': ('Last signal', 'آخر إشارة', 'Letztes Signal', 'Última señal', 'Dernier signal', 'Последний сигнал', '最近一次信号'),
'valid': ('Certificate valid until', 'الشهادة صالحة حتى', 'Zertifikat gültig bis', 'Certificado válido hasta', 'Certificat valable jusqu’au', 'Сертификат действует до', '证书有效期至'),
'looked': ('Last look', 'آخر فحص', 'Zuletzt geprüft', 'Última revisión', 'Dernière vérification', 'Последняя проверка', '最近检查'),
'sign_in': ('Sign in', 'تسجيل الدخول', 'Anmelden', 'Iniciar sesión', 'Se connecter', 'Войти', '登录'),
}
here = os.path.dirname(os.path.abspath(__file__)) + '/BloxentStatus/lang/'
for at, l in enumerate(L):
    os.makedirs(here + l, exist_ok=True)
    lines = [f"    '{key}' => '{said[at]}'," for key, said in W.items() if len(said) == 7 and "'" not in said[at]]
    assert len(lines) == len(W), (l, [k for k, s in W.items() if len(s) != 7 or "'" in s[at]])
    open(here + l + '/t.php', 'w', encoding='utf8', newline='\n').write("<?php\n\nreturn [\n" + '\n'.join(lines) + "\n];\n")
print(len(W), 'words')
