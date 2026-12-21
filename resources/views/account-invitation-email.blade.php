<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <title>Invitation</title>
</head>
<body style="margin: 0; padding: 40px 16px; background-color: #F1F8E9; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;">
  <table width="100%" cellpadding="0" cellspacing="0" role="presentation">
    <tr>
      <td align="center">
        <table width="560" cellpadding="0" cellspacing="0" role="presentation" style="max-width: 560px; background-color: #ffffff; border: 1px solid #C5E1A5; border-radius: 8px;">
          <tr>
            <td style="padding: 36px 32px 8px; color: #33691E; font-size: 17px; line-height: 1.6; text-align: center;">
              {{ $inviterName }} at {{ $inviterEmail }} is inviting you to
              {{ $readonly ? 'view' : 'have an equal share in' }}
              their On Top of the Bills account, <strong>{{ $accountName }}</strong>.
            </td>
          </tr>
          <tr>
            <td align="center" style="padding: 24px 32px 36px;">
              <a href="{{ $acceptUrl }}" style="display: inline-block; background-color: #558B2F; color: #ffffff; padding: 12px 26px; border-radius: 6px; font-weight: 600; font-size: 15px; text-decoration: none;">Click here to accept</a>
            </td>
          </tr>
          <tr>
            <td style="padding: 0 32px 28px; color: #6b7d5c; font-size: 12px; line-height: 1.5; text-align: center;">
              The link works once, for 7 days. If you weren't expecting this, you can ignore it.
            </td>
          </tr>
        </table>
      </td>
    </tr>
  </table>
</body>
</html>
