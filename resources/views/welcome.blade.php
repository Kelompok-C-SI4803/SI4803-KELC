<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PijatNetra | Sistem Informasi Manajemen & Pemesanan Layanan Terapi Pijat Tunanetra</title>
    <meta name="description" content="Platform manajemen dan pemesanan layanan terapi pijat profesional oleh terapis tunanetra bersertifikasi. Aksesibel, transparan, dan inklusif.">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        /* ==========================================================================
           COLOR PALETTE: STRICTLY BLUE, WHITE, AND BLACK
           NO GLOW EFFECTS, CRISP AND HIGH CONTRAST ACCESSIBILITY
           ========================================================================== */
        :root {
            --color-black: #090d16;
            --color-black-soft: #111827;
            --color-black-surface: #1f2937;
            --color-blue-dark: #1e3a8a;
            --color-blue-primary: #1d4ed8;
            --color-blue-vibrant: #2563eb;
            --color-blue-light: #3b82f6;
            --color-blue-ice: #eff6ff;
            --color-blue-subtle: #dbeafe;
            --color-white: #ffffff;
            --color-white-off: #f8fafc;
            --color-border: #e2e8f0;
            --color-border-dark: #334155;
            --color-text-primary: #090d16;
            --color-text-secondary: #334155;
            --color-text-muted: #64748b;
            --font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;
            --base-font-size: 16px;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        html {
            font-size: var(--base-font-size);
            scroll-behavior: smooth;
        }

        body {
            font-family: var(--font-family);
            background-color: var(--color-white-off);
            color: var(--color-text-primary);
            line-height: 1.6;
            -webkit-font-smoothing: antialiased;
        }

        /* Accessibility: Skip Link */
        .skip-link {
            position: absolute;
            top: -40px;
            left: 1rem;
            background: var(--color-blue-primary);
            color: var(--color-white);
            padding: 0.5rem 1rem;
            z-index: 1000;
            text-decoration: none;
            font-weight: 700;
            border-radius: 4px;
            transition: top 0.2s ease;
        }
        .skip-link:focus {
            top: 1rem;
        }

        a {
            color: inherit;
            text-decoration: none;
        }

        /* Top Accessibility Bar */
        .top-bar {
            background-color: var(--color-black);
            color: var(--color-white);
            padding: 0.5rem 1.5rem;
            font-size: 0.85rem;
            border-bottom: 1px solid var(--color-border-dark);
        }
        .top-bar-container {
            max-width: 1200px;
            margin: 0 auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 0.5rem;
        }
        .sdg-badges {
            display: flex;
            gap: 0.5rem;
            align-items: center;
        }
        .badge-pill {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            background-color: var(--color-blue-dark);
            color: var(--color-white);
            padding: 0.2rem 0.6rem;
            border-radius: 999px;
            font-size: 0.75rem;
            font-weight: 700;
            letter-spacing: 0.02em;
        }
        .accessibility-tools {
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }
        .text-size-btn {
            background: transparent;
            border: 1px solid var(--color-border-dark);
            color: var(--color-white);
            padding: 0.15rem 0.5rem;
            border-radius: 4px;
            cursor: pointer;
            font-weight: 700;
            font-size: 0.75rem;
            transition: background 0.15s;
        }
        .text-size-btn:hover, .text-size-btn:focus {
            background: var(--color-blue-primary);
            outline: 2px solid var(--color-white);
        }

        /* Main Navigation */
        .navbar {
            background-color: var(--color-white);
            border-bottom: 2px solid var(--color-border);
            position: sticky;
            top: 0;
            z-index: 100;
        }
        .nav-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 1rem 1.5rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .brand {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            font-weight: 800;
            font-size: 1.35rem;
            color: var(--color-black);
            letter-spacing: -0.02em;
        }
        .brand-icon {
            width: 36px;
            height: 36px;
            background-color: var(--color-blue-primary);
            color: var(--color-white);
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 800;
            font-size: 1.1rem;
            border: 2px solid var(--color-black);
        }
        .brand span.accent {
            color: var(--color-blue-primary);
        }
        .nav-links {
            display: flex;
            align-items: center;
            gap: 1.75rem;
            list-style: none;
        }
        .nav-links a {
            color: var(--color-text-secondary);
            font-weight: 600;
            font-size: 0.95rem;
            padding: 0.25rem 0;
            border-bottom: 2px solid transparent;
            transition: all 0.15s ease-in-out;
        }
        .nav-links a:hover, .nav-links a:focus {
            color: var(--color-blue-primary);
            border-bottom-color: var(--color-blue-primary);
        }
        .nav-actions {
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        /* Crisp Buttons - NO GLOW */
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            padding: 0.65rem 1.25rem;
            font-weight: 700;
            font-size: 0.95rem;
            border-radius: 6px;
            cursor: pointer;
            transition: all 0.15s ease-in-out;
            text-align: center;
            border: 2px solid transparent;
            text-decoration: none;
        }
        .btn-primary {
            background-color: var(--color-blue-primary);
            color: var(--color-white);
            border-color: var(--color-blue-primary);
        }
        .btn-primary:hover, .btn-primary:focus {
            background-color: var(--color-blue-dark);
            border-color: var(--color-blue-dark);
            color: var(--color-white);
        }
        .btn-secondary {
            background-color: var(--color-white);
            color: var(--color-black);
            border-color: var(--color-black);
        }
        .btn-secondary:hover, .btn-secondary:focus {
            background-color: var(--color-black);
            color: var(--color-white);
        }
        .btn-outline-blue {
            background-color: var(--color-white);
            color: var(--color-blue-primary);
            border-color: var(--color-blue-primary);
        }
        .btn-outline-blue:hover, .btn-outline-blue:focus {
            background-color: var(--color-blue-ice);
            color: var(--color-blue-dark);
            border-color: var(--color-blue-dark);
        }
        .btn-lg {
            padding: 0.85rem 1.75rem;
            font-size: 1.05rem;
        }

        /* Hero Section */
        .hero {
            background-color: var(--color-white);
            border-bottom: 2px solid var(--color-border);
            padding: 4.5rem 1.5rem;
        }
        .hero-container {
            max-width: 1200px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: 1.2fr 0.8fr;
            gap: 3.5rem;
            align-items: center;
        }
        .hero-badge-tag {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            background-color: var(--color-blue-ice);
            color: var(--color-blue-dark);
            border: 1px solid var(--color-blue-subtle);
            padding: 0.4rem 0.9rem;
            border-radius: 999px;
            font-size: 0.85rem;
            font-weight: 700;
            margin-bottom: 1.25rem;
        }
        .hero-title {
            font-size: 2.75rem;
            line-height: 1.15;
            font-weight: 800;
            color: var(--color-black);
            margin-bottom: 1.25rem;
            letter-spacing: -0.03em;
        }
        .hero-title .highlight {
            color: var(--color-blue-primary);
            text-decoration: underline;
            text-decoration-color: var(--color-blue-light);
            text-underline-offset: 6px;
        }
        .hero-description {
            font-size: 1.15rem;
            color: var(--color-text-secondary);
            margin-bottom: 2rem;
            max-width: 620px;
            line-height: 1.6;
        }
        .hero-cta-group {
            display: flex;
            flex-wrap: wrap;
            gap: 1rem;
            margin-bottom: 2.5rem;
        }
        .hero-trust-bar {
            display: flex;
            gap: 2rem;
            border-top: 1px solid var(--color-border);
            padding-top: 1.75rem;
        }
        .trust-item {
            display: flex;
            flex-direction: column;
        }
        .trust-item-value {
            font-size: 1.5rem;
            font-weight: 800;
            color: var(--color-black);
        }
        .trust-item-label {
            font-size: 0.85rem;
            color: var(--color-text-muted);
            font-weight: 600;
        }

        /* Hero Right Card: Tactile Card */
        .hero-card {
            background-color: var(--color-white);
            border: 2px solid var(--color-black);
            border-radius: 12px;
            padding: 2rem;
            box-shadow: 6px 6px 0px var(--color-black);
        }
        .hero-card-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            border-bottom: 2px solid var(--color-border);
            padding-bottom: 1rem;
            margin-bottom: 1.25rem;
        }
        .hero-card-title {
            font-size: 1.15rem;
            font-weight: 800;
            color: var(--color-black);
        }
        .status-indicator {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            font-size: 0.75rem;
            font-weight: 700;
            background-color: var(--color-blue-ice);
            color: var(--color-blue-primary);
            padding: 0.25rem 0.6rem;
            border-radius: 4px;
            border: 1px solid var(--color-blue-primary);
        }
        .preview-list {
            list-style: none;
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }
        .preview-item {
            display: flex;
            gap: 0.85rem;
            align-items: flex-start;
            padding: 0.75rem;
            background-color: var(--color-white-off);
            border-radius: 8px;
            border: 1px solid var(--color-border);
        }
        .preview-icon {
            width: 32px;
            height: 32px;
            border-radius: 6px;
            background-color: var(--color-blue-primary);
            color: var(--color-white);
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 800;
            font-size: 0.85rem;
            flex-shrink: 0;
        }
        .preview-text h4 {
            font-size: 0.95rem;
            font-weight: 700;
            color: var(--color-black);
            margin-bottom: 0.15rem;
        }
        .preview-text p {
            font-size: 0.8rem;
            color: var(--color-text-secondary);
        }

        /* Section Layouts */
        .section {
            padding: 5rem 1.5rem;
        }
        .section-white {
            background-color: var(--color-white);
            border-bottom: 2px solid var(--color-border);
        }
        .section-dark {
            background-color: var(--color-black);
            color: var(--color-white);
            border-bottom: 2px solid var(--color-border-dark);
        }
        .section-header {
            text-align: center;
            max-width: 720px;
            margin: 0 auto 3.5rem auto;
        }
        .section-eyebrow {
            display: inline-block;
            font-size: 0.85rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: var(--color-blue-primary);
            margin-bottom: 0.5rem;
        }
        .section-dark .section-eyebrow {
            color: var(--color-blue-light);
        }
        .section-title {
            font-size: 2.15rem;
            font-weight: 800;
            color: var(--color-black);
            letter-spacing: -0.02em;
            margin-bottom: 0.75rem;
        }
        .section-dark .section-title {
            color: var(--color-white);
        }
        .section-subtitle {
            font-size: 1.05rem;
            color: var(--color-text-secondary);
        }
        .section-dark .section-subtitle {
            color: var(--color-border);
        }

        /* Grid Cards */
        .grid-3 {
            max-width: 1200px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
            gap: 2rem;
        }
        .grid-4 {
            max-width: 1200px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.75rem;
        }

        .feature-card {
            background-color: var(--color-white);
            border: 2px solid var(--color-border);
            border-radius: 10px;
            padding: 2rem;
            transition: transform 0.15s ease, border-color 0.15s ease;
        }
        .feature-card:hover {
            border-color: var(--color-blue-primary);
            transform: translateY(-2px);
        }
        .feature-card-dark {
            background-color: var(--color-black-soft);
            border: 2px solid var(--color-border-dark);
            border-radius: 10px;
            padding: 2rem;
            color: var(--color-white);
        }
        .feature-card-dark:hover {
            border-color: var(--color-blue-light);
            transform: translateY(-2px);
        }
        .feature-icon-box {
            width: 48px;
            height: 48px;
            border-radius: 8px;
            background-color: var(--color-blue-ice);
            color: var(--color-blue-primary);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.25rem;
            font-weight: 800;
            margin-bottom: 1.25rem;
            border: 2px solid var(--color-blue-subtle);
        }
        .feature-card-dark .feature-icon-box {
            background-color: var(--color-black-surface);
            color: var(--color-blue-light);
            border-color: var(--color-blue-dark);
        }
        .feature-card h3 {
            font-size: 1.25rem;
            font-weight: 800;
            margin-bottom: 0.65rem;
            color: var(--color-black);
        }
        .feature-card-dark h3 {
            color: var(--color-white);
        }
        .feature-card p {
            color: var(--color-text-secondary);
            font-size: 0.95rem;
            line-height: 1.6;
        }
        .feature-card-dark p {
            color: var(--color-border);
        }

        /* Role Persona Showcase */
        .role-tabs {
            max-width: 1200px;
            margin: 0 auto;
            border: 2px solid var(--color-black);
            background-color: var(--color-white);
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 6px 6px 0px var(--color-black);
        }
        .role-nav {
            display: flex;
            border-bottom: 2px solid var(--color-black);
            background-color: var(--color-white-off);
        }
        .role-btn {
            flex: 1;
            padding: 1.25rem 1rem;
            font-size: 1.05rem;
            font-weight: 800;
            background: transparent;
            border: none;
            cursor: pointer;
            color: var(--color-text-secondary);
            border-right: 1px solid var(--color-border);
            transition: all 0.15s ease;
            text-align: center;
        }
        .role-btn:last-child {
            border-right: none;
        }
        .role-btn.active {
            background-color: var(--color-blue-primary);
            color: var(--color-white);
        }
        .role-content {
            padding: 2.5rem;
            display: none;
        }
        .role-content.active {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 2.5rem;
            align-items: center;
        }
        .role-title {
            font-size: 1.75rem;
            font-weight: 800;
            margin-bottom: 0.75rem;
            color: var(--color-black);
        }
        .role-desc {
            font-size: 1rem;
            color: var(--color-text-secondary);
            margin-bottom: 1.5rem;
        }
        .role-checklist {
            list-style: none;
            display: flex;
            flex-direction: column;
            gap: 0.75rem;
            margin-bottom: 1.75rem;
        }
        .role-checklist li {
            display: flex;
            align-items: flex-start;
            gap: 0.65rem;
            font-size: 0.95rem;
            font-weight: 600;
            color: var(--color-black);
        }
        .role-checklist svg {
            color: var(--color-blue-primary);
            flex-shrink: 0;
            margin-top: 2px;
        }
        .role-preview-box {
            background-color: var(--color-white-off);
            border: 2px solid var(--color-border);
            border-radius: 8px;
            padding: 1.75rem;
        }
        .preview-box-header {
            font-weight: 800;
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: var(--color-blue-primary);
            margin-bottom: 1rem;
            padding-bottom: 0.5rem;
            border-bottom: 1px solid var(--color-border);
        }

        /* How it Works / Workflow */
        .steps-container {
            max-width: 1200px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 1.5rem;
            position: relative;
        }
        .step-item {
            background-color: var(--color-white);
            border: 2px solid var(--color-border);
            border-radius: 10px;
            padding: 1.75rem;
            position: relative;
        }
        .step-number {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background-color: var(--color-black);
            color: var(--color-white);
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 800;
            font-size: 1rem;
            margin-bottom: 1rem;
            border: 2px solid var(--color-blue-primary);
        }
        .step-title {
            font-size: 1.1rem;
            font-weight: 800;
            color: var(--color-black);
            margin-bottom: 0.5rem;
        }
        .step-desc {
            font-size: 0.9rem;
            color: var(--color-text-secondary);
            line-height: 1.5;
        }

        /* Accessibility Commitment Box */
        .accessibility-banner {
            max-width: 1200px;
            margin: 0 auto;
            background-color: var(--color-blue-ice);
            border: 2px solid var(--color-blue-primary);
            border-radius: 12px;
            padding: 2.5rem;
            display: grid;
            grid-template-columns: 1.2fr 0.8fr;
            gap: 2rem;
            align-items: center;
        }
        .access-title {
            font-size: 1.6rem;
            font-weight: 800;
            color: var(--color-black);
            margin-bottom: 0.75rem;
        }
        .access-desc {
            font-size: 0.95rem;
            color: var(--color-text-secondary);
            line-height: 1.6;
        }
        .access-points {
            display: flex;
            flex-direction: column;
            gap: 0.75rem;
        }
        .access-point-item {
            background-color: var(--color-white);
            border: 1px solid var(--color-blue-subtle);
            border-radius: 6px;
            padding: 0.75rem 1rem;
            font-weight: 700;
            font-size: 0.85rem;
            color: var(--color-black);
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        /* FAQ Section */
        .faq-container {
            max-width: 800px;
            margin: 0 auto;
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }
        .faq-item {
            background-color: var(--color-white);
            border: 2px solid var(--color-border);
            border-radius: 8px;
            overflow: hidden;
        }
        .faq-question {
            width: 100%;
            text-align: left;
            background: transparent;
            border: none;
            padding: 1.25rem 1.5rem;
            font-size: 1.05rem;
            font-weight: 700;
            color: var(--color-black);
            cursor: pointer;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .faq-question:hover, .faq-question:focus {
            color: var(--color-blue-primary);
        }
        .faq-answer {
            padding: 0 1.5rem 1.25rem 1.5rem;
            font-size: 0.95rem;
            color: var(--color-text-secondary);
            line-height: 1.6;
            display: none;
            border-top: 1px solid var(--color-border);
            padding-top: 1rem;
        }
        .faq-item.open .faq-answer {
            display: block;
        }
        .faq-icon {
            font-weight: 800;
            font-size: 1.2rem;
            color: var(--color-blue-primary);
        }

        /* Footer */
        .footer {
            background-color: var(--color-black);
            color: var(--color-white);
            padding: 4rem 1.5rem 2rem 1.5rem;
            border-top: 3px solid var(--color-blue-primary);
        }
        .footer-container {
            max-width: 1200px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: 2fr 1fr 1fr;
            gap: 3rem;
            margin-bottom: 3rem;
        }
        .footer-brand h3 {
            font-size: 1.35rem;
            font-weight: 800;
            margin-bottom: 0.75rem;
        }
        .footer-brand p {
            color: var(--color-border);
            font-size: 0.9rem;
            max-width: 440px;
            line-height: 1.6;
            margin-bottom: 1.25rem;
        }
        .footer-col h4 {
            font-size: 1rem;
            font-weight: 700;
            margin-bottom: 1rem;
            color: var(--color-white);
            border-bottom: 1px solid var(--color-border-dark);
            padding-bottom: 0.5rem;
        }
        .footer-col ul {
            list-style: none;
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }
        .footer-col a {
            color: var(--color-border);
            font-size: 0.85rem;
            transition: color 0.15s;
        }
        .footer-col a:hover, .footer-col a:focus {
            color: var(--color-blue-light);
        }
        .footer-bottom {
            max-width: 1200px;
            margin: 0 auto;
            border-top: 1px solid var(--color-border-dark);
            padding-top: 1.5rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 0.8rem;
            color: var(--color-text-muted);
            flex-wrap: wrap;
            gap: 1rem;
        }

        /* Modal Dialog for Clean Demo/PBI Notice */
        .modal-backdrop {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(9, 13, 22, 0.8);
            z-index: 1000;
            align-items: center;
            justify-content: center;
            padding: 1.5rem;
        }
        .modal-dialog {
            background-color: var(--color-white);
            border: 3px solid var(--color-black);
            border-radius: 10px;
            max-width: 540px;
            width: 100%;
            padding: 2rem;
            box-shadow: 8px 8px 0px var(--color-black);
        }
        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
            border-bottom: 2px solid var(--color-border);
            padding-bottom: 0.75rem;
        }
        .modal-title {
            font-size: 1.25rem;
            font-weight: 800;
            color: var(--color-black);
        }
        .modal-close {
            background: none;
            border: none;
            font-size: 1.5rem;
            font-weight: 800;
            cursor: pointer;
            color: var(--color-black);
        }

        /* Responsive */
        @media (max-width: 992px) {
            .hero-container {
                grid-template-columns: 1fr;
                gap: 2.5rem;
            }
            .role-content.active {
                grid-template-columns: 1fr;
            }
            .steps-container {
                grid-template-columns: 1fr 1fr;
            }
            .accessibility-banner {
                grid-template-columns: 1fr;
            }
            .footer-container {
                grid-template-columns: 1fr;
                gap: 2rem;
            }
        }
        @media (max-width: 640px) {
            .hero-title {
                font-size: 2.1rem;
            }
            .steps-container {
                grid-template-columns: 1fr;
            }
            .nav-links {
                display: none;
            }
            .hero-trust-bar {
                flex-direction: column;
                gap: 1rem;
            }
            .role-nav {
                flex-direction: column;
            }
            .role-btn {
                border-right: none;
                border-bottom: 1px solid var(--color-border);
            }
        }
    </style>
</head>
<body>
    <a href="#main-content" class="skip-link">Lewati ke Konten Utama (Skip to Main Content)</a>

    <!-- Top Accessibility & SDG Bar -->
    <aside class="top-bar" aria-label="Informasi SDGs dan Aksesibilitas">
        <div class="top-bar-container">
            <div class="sdg-badges">
                <span class="badge-pill" title="Mendukung SDG 8: Pekerjaan Layak dan Pertumbuhan Ekonomi">
                    <strong>SDG 8</strong> Pekerjaan Layak & Pertumbuhan Ekonomi
                </span>
                <span class="badge-pill" title="Mendukung SDG 10: Berkurangnya Kesenjangan">
                    <strong>SDG 10</strong> Berkurangnya Kesenjangan
                </span>
            </div>
            <div class="accessibility-tools">
                <span>Ukuran Teks:</span>
                <button type="button" class="text-size-btn" id="btn-text-sm" aria-label="Kecilkan Teks">A-</button>
                <button type="button" class="text-size-btn" id="btn-text-reset" aria-label="Ukuran Teks Normal">A</button>
                <button type="button" class="text-size-btn" id="btn-text-lg" aria-label="Besarkan Teks">A+</button>
            </div>
        </div>
    </aside>

    <!-- Header Navigation -->
    <header class="navbar" role="banner">
        <div class="nav-container">
            <a href="/" class="brand" aria-label="PijatNetra Beranda">
                <div class="brand-icon" aria-hidden="true">PN</div>
                <div>Pijat<span class="accent">Netra</span></div>
            </a>

            <nav aria-label="Navigasi Utama">
                <ul class="nav-links">
                    <li><a href="#tentang">Tentang Platform</a></li>
                    <li><a href="#peran">Peran Pengguna</a></li>
                    <li><a href="#alur">Alur Layanan</a></li>
                    <li><a href="#aksesibilitas">Aksesibilitas</a></li>
                    <li><a href="#faq">FAQ</a></li>
                </ul>
            </nav>

            <div class="nav-actions">
                @auth
                @if(Auth::user()->role === 'admin')
                    <a href="{{ route('admin.dashboard') }}" class="btn btn-primary btn-sm">Dasbor Admin</a>
                @endif
                    <a href="{{ route('profile.edit') }}" class="btn btn-secondary">
                        Profil Saya ({{ Str::limit(Auth::user()->name, 14) }})
                    </a>
                    <form method="POST" action="{{ route('logout') }}" style="display: inline;">
                        @csrf
                        <button type="submit" class="btn btn-primary">Keluar</button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="btn btn-secondary">Masuk</a>
                    <a href="{{ route('register') }}" class="btn btn-primary">Daftar Akun</a>
                    <a href="{{ route('register', ['role' => 'therapist']) }}" class="btn btn-secondary">Daftar Mitra</a>
                @endauth
            </div>
        </div>
    </header>

    <main id="main-content">
        <!-- Hero Section -->
        <section class="hero" aria-labelledby="hero-heading">
            <div class="hero-container">
                <div class="hero-content">
                    <div class="hero-badge-tag">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                        Sistem Informasi Terverifikasi & Inklusif
                    </div>
                    <h1 id="hero-heading" class="hero-title">
                        Pemberdayaan Terapis Tunanetra dengan <span class="highlight">Layanan Terapi Terpercaya</span>
                    </h1>
                    <p class="hero-description">
                        Platform manajemen pemesanan terapi pijat yang dirancang ramah disabilitas (TalkBack/VoiceOver), menghubungkan pelanggan dengan terapis tunanetra bersertifikasi secara profesional, aman, dan berdaya guna.
                    </p>
                    <div class="hero-cta-group">
                        <button type="button" class="btn btn-primary btn-lg" onclick="openModal('Pemesanan Layanan', 'Fitur pencarian dan pemesanan slot terapis akan diaktifkan secara bertahap pada Sprint 1 (Pencarian & Jadwal) dan Sprint 2 (Booking & DP).')">
                            Mulai Pesan Layanan
                        </button>
                        <a href="#alur" class="btn btn-outline-blue btn-lg">Pelajari Alur Kerja</a>
                    </div>
                    <div class="hero-trust-bar">
                        <div class="trust-item">
                            <span class="trust-item-value">100%</span>
                            <span class="trust-item-label">Terapis Bersertifikasi</span>
                        </div>
                        <div class="trust-item">
                            <span class="trust-item-value">WCAG 2.1</span>
                            <span class="trust-item-label">Standar Aksesibilitas</span>
                        </div>
                        <div class="trust-item">
                            <span class="trust-item-value">Real-Time</span>
                            <span class="trust-item-label">Manajemen Slot Jadwal</span>
                        </div>
                    </div>
                </div>

                <!-- Hero Right: Interactive Dashboard Preview Card -->
                <div class="hero-card" role="region" aria-label="Ringkasan Pilar Layanan">
                    <div class="hero-card-header">
                        <div class="hero-card-title">Pilar Utama Layanan</div>
                        <span class="status-indicator">Inklusif & Aman</span>
                    </div>
                    <ul class="preview-list">
                        <li class="preview-item">
                            <div class="preview-icon">01</div>
                            <div class="preview-text">
                                <h4>Aksesibilitas Tanpa Hambatan</h4>
                                <p>Kompatibel penuh dengan pembaca layar untuk kemandirian terapis dan pelanggan disabilitas.</p>
                            </div>
                        </li>
                        <li class="preview-item">
                            <div class="preview-icon">02</div>
                            <div class="preview-text">
                                <h4>Jadwal Anti-Bentrok</h4>
                                <p>Penguncian slot otomatis untuk memastikan janji temu berjalan tepat waktu.</p>
                            </div>
                        </li>
                        <li class="preview-item">
                            <div class="preview-icon">03</div>
                            <div class="preview-text">
                                <h4>Verifikasi Ketat & Transparan</h4>
                                <p>Validasi dokumen identitas dan sertifikat keahlian oleh admin platform secara ketat.</p>
                            </div>
                        </li>
                    </ul>
                </div>
            </div>
        </section>

        <!-- Core Pillars Section -->
        <section id="tentang" class="section section-white" aria-labelledby="features-heading">
            <div class="section-header">
                <span class="section-eyebrow">Nilai Tambah Platform</span>
                <h2 id="features-heading" class="section-title">Solusi Menyeluruh untuk Terapis & Pelanggan</h2>
                <p class="section-subtitle">Membangun ekosistem pekerjaan yang layak (SDG 8) dan mengurangi kesenjangan akses ekonomi (SDG 10).</p>
            </div>

            <div class="grid-3">
                <div class="feature-card">
                    <div class="feature-icon-box">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/></svg>
                    </div>
                    <h3>Manajemen Slot & Wilayah</h3>
                    <p>Terapis dapat mengatur jam kerja mingguan, memblokir slot istirahat, serta menentukan area jangkauan dan tarif layanan secara fleksibel.</p>
                </div>

                <div class="feature-card">
                    <div class="feature-icon-box">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/></svg>
                    </div>
                    <h3>Keamanan & Audit Privasi</h3>
                    <p>Enkripsi data pribadi, catatan kesehatan terproteksi, autentikasi berbasis peran (RBAC), serta pencatatan audit log transaksi yang ketat.</p>
                </div>

                <div class="feature-card">
                    <div class="feature-icon-box">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect width="20" height="14" x="2" y="5" rx="2"/><line x1="2" x2="22" y1="10" y2="10"/></svg>
                    </div>
                    <h3>Bagi Hasil & Dompet Digital</h3>
                    <p>Perhitungan komisi otomatis yang transparan, penarikan saldo pendapatan langsung ke e-wallet, dan laporan keuangan terstruktur.</p>
                </div>
            </div>
        </section>

        <!-- Role Personas Section -->
        <section id="peran" class="section" style="background-color: var(--color-white-off); border-bottom: 2px solid var(--color-border);" aria-labelledby="roles-heading">
            <div class="section-header">
                <span class="section-eyebrow">Aktor & Peran</span>
                <h2 id="roles-heading" class="section-title">Sistem yang Dirancang Khusus untuk Tiga Peran</h2>
                <p class="section-subtitle">Setiap peran mendapatkan antarmuka yang disesuaikan dengan kebutuhan dan hak akses masing-masing.</p>
            </div>

            <div class="role-tabs">
                <div class="role-nav" role="tablist" aria-label="Pilihan Peran">
                    <button type="button" class="role-btn active" role="tab" aria-selected="true" aria-controls="role-customer" id="tab-customer">
                        1. Pelanggan (Customer)
                    </button>
                    <button type="button" class="role-btn" role="tab" aria-selected="false" aria-controls="role-therapist" id="tab-therapist">
                        2. Terapis Tunanetra
                    </button>
                    <button type="button" class="role-btn" role="tab" aria-selected="false" aria-controls="role-admin" id="tab-admin">
                        3. Admin Platform
                    </button>
                </div>

                <!-- Customer Pane -->
                <div class="role-content active" id="role-customer" role="tabpanel" aria-labelledby="tab-customer">
                    <div>
                        <h3 class="role-title">Kemudahan Mencari & Memesan Layanan Terapi</h3>
                        <p class="role-desc">Pelanggan dapat menemukan terapis terdekat yang sesuai dengan keluhan, memeriksa profil dan ulasan, serta melakukan pemesanan tanpa repot.</p>
                        <ul class="role-checklist">
                            <li>
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>
                                Filter pencarian berdasarkan lokasi, jenis terapi, rating, dan ketersediaan waktu.
                            </li>
                            <li>
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>
                                Informasi profil terapis yang transparan disertai sertifikasi resmi.
                            </li>
                            <li>
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>
                                Pembayaran aman dengan riwayat pemesanan yang jelas.
                            </li>
                        </ul>
                        <a href="{{ route('register') }}" class="btn btn-primary">
                            Daftar Akun Pelanggan
                        </a>
                    </div>
                    <div class="role-preview-box">
                        <div class="preview-box-header">PBI Terkait Pelanggan (Sprint 1)</div>
                        <ul style="list-style: none; display: flex; flex-direction: column; gap: 0.75rem; font-size: 0.9rem;">
                            <li><strong>PBI 1:</strong> Manajemen Akun & Profil Pengguna</li>
                            <li><strong>PBI 6:</strong> Pencarian & Penyaringan Terapis</li>
                            <li><strong>PBI 7:</strong> Melihat Profil, Layanan, Tarif & Ulasan</li>
                            <li><strong>PBI 10:</strong> Pencarian Berdasarkan Wilayah & Jam Spesifik</li>
                        </ul>
                    </div>
                </div>

                <!-- Therapist Pane -->
                <div class="role-content" id="role-therapist" role="tabpanel" aria-labelledby="tab-therapist">
                    <div>
                        <h3 class="role-title">Kemandirian Bekerja Ramah Pembaca Layar</h3>
                        <p class="role-desc">Antarmuka terapis dioptimalkan agar dapat dioperasikan secara mandiri menggunakan teknologi bantu audio (TalkBack / VoiceOver).</p>
                        <ul class="role-checklist">
                            <li>
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>
                                Kontrol berlabel jelas dengan urutan fokus tabulator yang logis.
                            </li>
                            <li>
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>
                                Pengaturan jam operasional mandiri dan penguncian slot otomatis.
                            </li>
                            <li>
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>
                                Dompet pendapatan mandiri dengan penarikan berkala.
                            </li>
                        </ul>
                        <a href="{{ route('register', ['role' => 'therapist']) }}" class="btn btn-primary">
                            Daftar Sebagai Terapis Mitra
                        </a>
                    </div>
                    <div class="role-preview-box">
                        <div class="preview-box-header">PBI Terkait Terapis (Sprint 1)</div>
                        <ul style="list-style: none; display: flex; flex-direction: column; gap: 0.75rem; font-size: 0.9rem;">
                            <li><strong>PBI 2:</strong> Pendaftaran Terapis & Dokumen Verifikasi</li>
                            <li><strong>PBI 8:</strong> Pengaturan Jam Kerja & Slot Waktu</li>
                            <li><strong>PBI 9:</strong> Pengaturan Area Wilayah Layanan & Tarif</li>
                            <li><strong>PBI 33:</strong> Enkripsi Data Pribadi & Keamanan Akun</li>
                        </ul>
                    </div>
                </div>

                <!-- Admin Pane -->
                <div class="role-content" id="role-admin" role="tabpanel" aria-labelledby="tab-admin">
                    <div>
                        <h3 class="role-title">Pengawasan & Pengendalian Kualitas Platform</h3>
                        <p class="role-desc">Admin bertindak sebagai penjamin mutu, memverifikasi sertifikat keahlian terapis, serta memantau kesehatan operasional sistem.</p>
                        <ul class="role-checklist">
                            <li>
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>
                                Verifikasi dan persetujuan/penolakan berkas pendaftaran mitra.
                            </li>
                            <li>
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>
                                Dasbor pemantauan komisi, katalog layanan, dan transaksi.
                            </li>
                            <li>
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>
                                Audit log lengkap untuk keamanan dan kepatuhan data.
                            </li>
                        </ul>
                        <button type="button" class="btn btn-secondary" onclick="openModal('Dasbor Admin', 'Dasbor pemantauan dan persetujuan verifikasi akan aktif pada Sprint 1 (PBI 3 & 5).')">
                            Pelajari Dasbor Admin
                        </button>
                    </div>
                    <div class="role-preview-box">
                        <div class="preview-box-header">PBI Terkait Admin (Sprint 1)</div>
                        <ul style="list-style: none; display: flex; flex-direction: column; gap: 0.75rem; font-size: 0.9rem;">
                            <li><strong>PBI 3:</strong> Persetujuan/Penolakan Pendaftaran Terapis</li>
                            <li><strong>PBI 5:</strong> Dasbor Pemantauan, Katalog Layanan & Komisi</li>
                            <li><strong>PBI 33:</strong> Log Audit & Manajemen Akses Berbasis Peran</li>
                        </ul>
                    </div>
                </div>
            </div>
        </section>

        <!-- How It Works Section -->
        <section id="alur" class="section section-white" aria-labelledby="workflow-heading">
            <div class="section-header">
                <span class="section-eyebrow">Alur Kerja</span>
                <h2 id="workflow-heading" class="section-title">Bagaimana Layanan Berjalan</h2>
                <p class="section-subtitle">Alur sederhana dan terstruktur dari pencarian hingga sesi selesai.</p>
            </div>

            <div class="steps-container">
                <div class="step-item">
                    <div class="step-number">1</div>
                    <h3 class="step-title">Pilih & Saring</h3>
                    <p class="step-desc">Pelanggan mencari terapis berdasarkan wilayah jangkauan, spesialisasi pijat, tarif, serta ulasan terverifikasi.</p>
                </div>
                <div class="step-item">
                    <div class="step-number">2</div>
                    <h3 class="step-title">Jadwalkan & Konfirmasi</h3>
                    <p class="step-desc">Tentukan tanggal dan jam dari slot ketersediaan terapis yang aktif tanpa risiko bentrok jadwal.</p>
                </div>
                <div class="step-item">
                    <div class="step-number">3</div>
                    <h3 class="step-title">Sesi & Konfirmasi</h3>
                    <p class="step-desc">Terapis hadir di lokasi, memulai sesi dengan verifikasi pelanggan, dan memberikan layanan profesional.</p>
                </div>
                <div class="step-item">
                    <div class="step-number">4</div>
                    <h3 class="step-title">Selesai & Ulasan</h3>
                    <p class="step-desc">Pembayaran otomatis tersalurkan ke saldo terapis secara transparan setelah sesi dinilai pelanggan.</p>
                </div>
            </div>
        </section>

        <!-- Accessibility Commitment Section -->
        <section id="aksesibilitas" class="section" style="background-color: var(--color-white-off); border-bottom: 2px solid var(--color-border);" aria-labelledby="accessibility-heading">
            <div class="accessibility-banner">
                <div>
                    <span class="section-eyebrow">Komitmen Aksesibilitas</span>
                    <h2 id="accessibility-heading" class="access-title">Inklusif dari Fondasi Desain</h2>
                    <p class="access-desc">
                        Aplikasi dibangun mengacu pada pedoman WCAG 2.1 AA dengan pengujian pembaca layar langsung. Kontras warna tinggi menggunakan palet Biru, Putih, dan Hitam untuk keterbacaan optimal tanpa efek visual yang mengaburkan fokus pembaca layar.
                    </p>
                </div>
                <div class="access-points">
                    <div class="access-point-item">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>
                        Navigasi keyboard lengkap tanpa mouse
                    </div>
                    <div class="access-point-item">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>
                        Label ARIA lengkap di setiap elemen kontrol
                    </div>
                    <div class="access-point-item">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>
                        Ukuran teks dinamis & rasio kontras tinggi
                    </div>
                </div>
            </div>
        </section>

        <!-- FAQ Section -->
        <section id="faq" class="section section-white" aria-labelledby="faq-heading">
            <div class="section-header">
                <span class="section-eyebrow">Pertanyaan Umum</span>
                <h2 id="faq-heading" class="section-title">Pertanyaan Seputar Platform</h2>
                <p class="section-subtitle">Jawaban cepat mengenai sistem pemesanan dan kemitraan terapis tunanetra.</p>
            </div>

            <div class="faq-container">
                <div class="faq-item">
                    <button type="button" class="faq-question" aria-expanded="false">
                        <span>Bagaimana cara terapis tunanetra menggunakan aplikasi ini?</span>
                        <span class="faq-icon" aria-hidden="true">+</span>
                    </button>
                    <div class="faq-answer">
                        Aplikasi dirancang secara khusus agar kompatibel penuh dengan aplikasi pembaca layar bawaan smartphone (seperti Google TalkBack pada Android dan Apple VoiceOver pada iOS). Setiap tombol, formulir, dan indikator status dilengkapi label teks deskriptif dan struktur urutan fokus yang logis.
                    </div>
                </div>

                <div class="faq-item">
                    <button type="button" class="faq-question" aria-expanded="false">
                        <span>Bagaimana sistem menjamin keamanan dan verifikasi terapis?</span>
                        <span class="faq-icon" aria-hidden="true">+</span>
                    </button>
                    <div class="faq-answer">
                        Setiap terapis wajib mengunggah identitas diri serta sertifikat keahlian terapi pijat yang valid. Pendaftaran akan ditinjau dan diverifikasi secara manual oleh admin platform sebelum akun terapis dapat menerima pesanan dari pelanggan.
                    </div>
                </div>

                <div class="faq-item">
                    <button type="button" class="faq-question" aria-expanded="false">
                        <span>Apakah pelanggan dapat membatalkan atau mengubah jadwal pesanan?</span>
                        <span class="faq-icon" aria-hidden="true">+</span>
                    </button>
                    <div class="faq-answer">
                        Pelanggan dapat melakukan pembatalan atau penjadwalan ulang sesuai kebijakan platform (maksimal H-2 sebelum waktu kegiatan) untuk melindungi hak pelanggan dan menjaga kepastian kompensasi bagi terapis jika pembatalan terjadi mendadak.
                    </div>
                </div>
            </div>
        </section>
    </main>

    <!-- Footer -->
    <footer class="footer" role="contentinfo">
        <div class="footer-container">
            <div class="footer-brand">
                <h3>PijatNetra</h3>
                <p>
                    Pengembangan Sistem Informasi Manajemen dan Pemesanan Layanan Terapi Pijat Tunanetra. Proyek pengembangan perangkat lunak berbasis Agile Scrum untuk mendukung kemandirian ekonomi penyandang disabilitas netra.
                </p>
                <div class="sdg-badges">
                    <span class="badge-pill">SDG 8: Decent Work</span>
                    <span class="badge-pill">SDG 10: Reduced Inequalities</span>
                </div>
            </div>

            <div class="footer-col">
                <h4>Navigasi</h4>
                <ul>
                    <li><a href="#tentang">Tentang Layanan</a></li>
                    <li><a href="#peran">Peran Pengguna</a></li>
                    <li><a href="#alur">Alur Layanan</a></li>
                    <li><a href="#aksesibilitas">Pedoman Aksesibilitas</a></li>
                    <li><a href="#faq">Tanya Jawab</a></li>
                </ul>
            </div>

            <div class="footer-col">
                <h4>Pengembang (Kelompok A-C)</h4>
                <ul>
                    <li>Rizky Saputra Al Amir</li>
                    <li>Ayya Fitriana Nafik</li>
                    <li>Irfani Zahra</li>
                    <li>Muhammad Aditya Wildan</li>
                    <li>Ikhwan Nur Hidayat</li>
                    <li>Zahra Daniah</li>
                    <li>Rizaldy Ramadhan</li>
                </ul>
            </div>
        </div>

        <div class="footer-bottom">
            <div>&copy; 2026 PijatNetra - SI4803 Kelompok A-C. Hak Cipta Dilindungi.</div>
            <div>Dibuat dengan Laravel Framework 11 & Vanilla CSS (Blue, White, Black).</div>
        </div>
    </footer>

    <!-- Interactive Notice Modal -->
    <div class="modal-backdrop" id="info-modal" role="dialog" aria-modal="true" aria-labelledby="modal-title-elem">
        <div class="modal-dialog">
            <div class="modal-header">
                <h3 class="modal-title" id="modal-title-elem">Informasi Sistem</h3>
                <button type="button" class="modal-close" onclick="closeModal()" aria-label="Tutup Jendela">&times;</button>
            </div>
            <div id="modal-body-elem" style="color: var(--color-text-secondary); line-height: 1.6; margin-bottom: 1.5rem;">
                <!-- Content injected dynamically -->
            </div>
            <div style="text-align: right;">
                <button type="button" class="btn btn-primary" onclick="closeModal()">Tutup</button>
            </div>
        </div>
    </div>

    <!-- Client-side script for interaction & accessibility -->
    <script>
        // Role Tabs Switching
        const roleButtons = document.querySelectorAll('.role-btn');
        const rolePanes = document.querySelectorAll('.role-content');

        roleButtons.forEach(button => {
            button.addEventListener('click', () => {
                const targetId = button.getAttribute('aria-controls');

                roleButtons.forEach(btn => {
                    btn.classList.remove('active');
                    btn.setAttribute('aria-selected', 'false');
                });
                rolePanes.forEach(pane => {
                    pane.classList.remove('active');
                });

                button.classList.add('active');
                button.setAttribute('aria-selected', 'true');
                const targetPane = document.getElementById(targetId);
                if (targetPane) {
                    targetPane.classList.add('active');
                }
            });
        });

        // FAQ Accordion
        const faqQuestions = document.querySelectorAll('.faq-question');
        faqQuestions.forEach(btn => {
            btn.addEventListener('click', () => {
                const parent = btn.parentElement;
                const isOpen = parent.classList.contains('open');

                document.querySelectorAll('.faq-item').forEach(item => {
                    item.classList.remove('open');
                    const qBtn = item.querySelector('.faq-question');
                    if (qBtn) qBtn.setAttribute('aria-expanded', 'false');
                    const icon = item.querySelector('.faq-icon');
                    if (icon) icon.textContent = '+';
                });

                if (!isOpen) {
                    parent.classList.add('open');
                    btn.setAttribute('aria-expanded', 'true');
                    const icon = btn.querySelector('.faq-icon');
                    if (icon) icon.textContent = '−';
                }
            });
        });

        // Text Size Scaler (Accessibility)
        let currentSize = 16;
        const htmlElem = document.documentElement;
        document.getElementById('btn-text-sm').addEventListener('click', () => {
            if (currentSize > 14) {
                currentSize -= 2;
                htmlElem.style.fontSize = currentSize + 'px';
            }
        });
        document.getElementById('btn-text-reset').addEventListener('click', () => {
            currentSize = 16;
            htmlElem.style.fontSize = '16px';
        });
        document.getElementById('btn-text-lg').addEventListener('click', () => {
            if (currentSize < 22) {
                currentSize += 2;
                htmlElem.style.fontSize = currentSize + 'px';
            }
        });

        // Modal Helper
        function openModal(title, message) {
            document.getElementById('modal-title-elem').textContent = title;
            document.getElementById('modal-body-elem').innerHTML = '<p>' + message + '</p>';
            const modal = document.getElementById('info-modal');
            modal.style.display = 'flex';
            document.body.style.overflow = 'hidden';
        }

        function closeModal() {
            const modal = document.getElementById('info-modal');
            modal.style.display = 'none';
            document.body.style.overflow = 'auto';
        }

        window.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') closeModal();
        });
    </script>
</body>
</html>
