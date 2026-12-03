<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Your Shipping Label Is Ready</title>
</head>
<body style="font-family: Arial, sans-serif; color: #0F2942; background-color: #FAF9F6; padding: 24px;">
    <div style="max-width: 560px; margin: 0 auto; background: #FFFFFF; border: 1px solid #E5E7EB; border-radius: 12px; padding: 28px;">
        <h1 style="margin: 0 0 12px; font-size: 20px;">Your Freightline Carriers Label Is Ready</h1>
        <p style="margin: 0 0 16px; font-size: 14px; color: #475569;">
            Your payment is confirmed and your consignment label has been generated.
        </p>

        <p style="margin: 0 0 8px; font-size: 14px;"><strong>Order Reference:</strong> {{ $shipment->order_ref }}</p>
        <p style="margin: 0 0 8px; font-size: 14px;"><strong>Service:</strong> {{ $shipment->service_name ?? 'Freightline Dispatch' }}</p>
        <p style="margin: 0 0 20px; font-size: 14px;"><strong>Tracking Number:</strong> {{ $shipment->tracking_number }}</p>

        <p style="margin: 0 0 20px;">
            <a href="{{ $labelSignedUrl }}" style="display: inline-block; background-color: #E85D3F; color: #FFFFFF; text-decoration: none; font-weight: 600; padding: 12px 20px; border-radius: 8px; font-size: 14px;">
                Download Shipping Label (PDF)
            </a>
        </p>

        <p style="margin: 0; font-size: 12px; color: #475569;">
            This secure download link expires in 24 hours. You can also track your consignment anytime at
            <a href="{{ route('track.show', $shipment) }}" style="color: #0F2942;">{{ route('track.show', $shipment) }}</a>.
        </p>
    </div>
</body>
</html>
