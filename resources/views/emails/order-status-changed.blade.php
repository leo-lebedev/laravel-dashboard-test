<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
</head>
<body style="font-family: sans-serif; color: #1f2937; line-height: 1.5;">
    <h2 style="margin-bottom: 4px;">Заказ #{{ $order->id }}</h2>
    <p style="color: #6b7280; margin-top: 0;">Статус вашего заказа изменён</p>

    <table style="border-collapse: collapse; margin: 16px 0;">
        <tr>
            <td style="padding: 4px 16px 4px 0; color: #6b7280;">Было:</td>
            <td>{{ $oldStatus }}</td>
        </tr>
        <tr>
            <td style="padding: 4px 16px 4px 0; color: #6b7280;">Стало:</td>
            <td><strong>{{ $order->status }}</strong></td>
        </tr>
        <tr>
            <td style="padding: 4px 16px 4px 0; color: #6b7280;">Сумма:</td>
            <td>{{ number_format((float) $order->total, 2, ',', ' ') }} ₽</td>
        </tr>
    </table>

    @if ($order->notes)
        <p style="color: #6b7280;">{{ $order->notes }}</p>
    @endif

    <p style="color: #6b7280; font-size: 13px;">
        По вопросам обращайтесь к вашему менеджеру.
    </p>
</body>
</html>
