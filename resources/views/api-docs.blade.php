<!doctype html>
<html>
<head>
    <title>BullionDesk Pricing Service — API Docs</title>
    <meta charset="utf-8" />
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/logo-icon.svg') }}" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swagger-ui-dist@5/swagger-ui.css" />
    <style>
        .topbar { display: flex; align-items: center; gap: 12px; padding: 12px 24px; background: #1c1e24; }
        .topbar img { height: 32px; }
    </style>
</head>
<body>
    <div class="topbar">
        <img src="{{ asset('images/logo.svg') }}" alt="BullionDesk">
    </div>
    <div id="swagger-ui"></div>
    <script src="https://cdn.jsdelivr.net/npm/swagger-ui-dist@5/swagger-ui-bundle.js"></script>
    <script>
        window.onload = () => {
            window.ui = SwaggerUIBundle({
                url: '/openapi.yaml',
                dom_id: '#swagger-ui',
            });
        };
    </script>
</body>
</html>
