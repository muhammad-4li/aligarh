<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Nothing to print</title>
    <style>
        body { font-family: system-ui, -apple-system, "Segoe UI", sans-serif; color: #0f1b3d; background: #f6f7fb; margin: 0; display: grid; place-items: center; min-height: 100vh; }
        main { max-width: 28rem; padding: 2rem; background: #fff; border: 1px solid #e3e6ef; border-radius: 12px; text-align: center; }
        h1 { font-size: 1.15rem; margin: 0 0 .5rem; }
        p { margin: 0 0 1.25rem; color: #4a5578; line-height: 1.5; }
        button { font: inherit; padding: .5rem 1rem; border-radius: 8px; border: 1px solid #c8cddc; background: #fff; cursor: pointer; }
    </style>
</head>
<body>
    <main>
        <h1>Nothing to print yet</h1>
        <p>{{ $message }}</p>
        <button type="button" onclick="window.close()">Close this tab</button>
    </main>
</body>
</html>
