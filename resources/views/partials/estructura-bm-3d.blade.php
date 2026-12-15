@php
    $labs3d = $labs ?? $bmLabs ?? [];
    $plantaBajaLabs = array_values(array_filter($labs3d, fn($l) => ($l['planta'] ?? 'Planta Baja') === 'Planta Baja'));
    $plantaAltaLabs = array_values(array_filter($labs3d, fn($l) => ($l['planta'] ?? '') === 'Planta Alta'));
    $totales3d = $bmTotales ?? ['disponible' => 88, 'ocupado' => 96, 'mantenimiento' => 16];
@endphp

<style>
    /* ===================================================================== */
    /* MOTOR ARQUITECTÓNICO 3D · SISTEMA DE GESTIÓN DE LABORATORIO DE TI · MATERIALES REALES DE CONSTRUCCIÓN */
    /* Nivel 1: Edificio Principal WebGL                                     */
    /* Nivel 2: Estructuras 3D Exteriores con Techo Terracota + Hover Card   */
    /* Nivel 3: Interior 3D del Salón con Mesas y 20 Monitores 3D Nítidos    */
    /* ===================================================================== */

    .bm-3d-stage {
        perspective: 1550px;
        perspective-origin: 50% 44%;
        background: linear-gradient(180deg, #B5DAF6 0%, #D6ECFA 38%, #EBF5F0 72%, #D7E8D4 100%);
        position: relative;
        overflow: hidden;
        overflow-anchor: none;
        user-select: none;
        -webkit-user-select: none;
        -webkit-touch-callout: none;
        touch-action: none;
        -ms-touch-action: none;
    }
    #bm-3d-viewport,
    #bm-3d-scene-container {
        touch-action: none;
        -ms-touch-action: none;
        overflow-anchor: none;
    }
    #bm-3d-selected-lab-panel {
        touch-action: pan-y;
        overflow-anchor: none;
    }
    .bm-3d-stage *,
    .bm-3d-stage *::before,
    .bm-3d-stage *::after {
        user-select: none;
        -webkit-user-select: none;
        -webkit-tap-highlight-color: transparent;
    }

    .bm-3d-ground-grid {
        position: absolute;
        inset: -35%;
        background: radial-gradient(circle at 50% 50%, rgba(255, 255, 255, 0.35) 0%, rgba(190, 218, 186, 0.45) 65%, transparent 100%);
        transform: rotateX(60deg) translateZ(-42px);
        pointer-events: none;
    }

    .bm-3d-rig {
        transform-style: preserve-3d;
        will-change: transform;
        position: relative;
        width: 1060px;
        height: 244px;
        flex-shrink: 0;
        margin: 0 auto;
    }

    /* Cimentación / Losa estructural de concreto basalto oscuro (#1F2937 con borde #374151) */
    .bm-3d-terracotta {
        position: absolute;
        inset: -16px -20px -18px -20px;
        background: linear-gradient(145deg, #1F2937 0%, #111827 100%);
        border: 2px solid #374151;
        border-radius: 6px;
        transform: translateZ(-14px);
        transform-style: preserve-3d;
        box-shadow:
            0 45px 70px -10px rgba(0, 0, 0, 0.75),
            0 20px 30px -8px rgba(0, 0, 0, 0.6);
    }
    .bm-3d-terracotta::after {
        content: '';
        position: absolute;
        left: -2px;
        right: -2px;
        bottom: -14px;
        height: 14px;
        background: linear-gradient(to bottom, #1F2937, #0B0F17);
        transform-origin: top;
        transform: rotateX(-90deg);
    }
    .bm-3d-terracotta::before {
        content: '';
        position: absolute;
        top: -2px;
        bottom: -2px;
        right: -14px;
        width: 14px;
        background: linear-gradient(to right, #1F2937, #0B0F17);
        transform-origin: left;
        transform: rotateY(90deg);
    }

    /* Pasillo perimetral de concreto pulido liso (SIN loseta) */
    .bm-3d-concrete-pad {
        position: absolute;
        inset: -8px -10px -10px -10px;
        background: linear-gradient(180deg, #D5D8DC 0%, #CFD4D9 100%);
        border: 1px solid #B0B7BD;
        border-radius: 4px;
        transform: translateZ(-5px);
        transform-style: preserve-3d;
        box-shadow: 0 10px 22px rgba(0, 0, 0, 0.35);
    }
    .bm-3d-concrete-pad::after {
        content: '';
        position: absolute;
        left: 0;
        right: 0;
        bottom: -8px;
        height: 8px;
        background: #B0B7BD;
        transform-origin: top;
        transform: rotateX(-90deg);
    }

    /* Estructura envolvente del edificio en concreto arquitectónico gris neutro (SIN loseta) */
    .bm-3d-building-shell {
        position: absolute;
        inset: 0;
        background: #D5D8DC;
        transform-style: preserve-3d;
        border-radius: 4px;
        border: 1px solid #B0B7BD;
    }

    /* Muro posterior general extruido hacia +Z (Altura 3D real de salón: 86px) */
    .bm-3d-wall-back {
        position: absolute;
        left: 0;
        right: 0;
        top: 0;
        height: 86px;
        background: linear-gradient(to bottom, #F4F1EA 0%, #EAE5DC 58%, #0D4A3E 58%, #0D4A3E 82%, #C8C3B8 82%, #C8C3B8 100%);
        border-top: 4px solid #E5E1D8;
        border-bottom: 1px solid #9CA3AF;
        transform-origin: top;
        transform: rotateX(-90deg) translateY(-86px);
        pointer-events: none;
    }

    /* Muro lateral izquierdo extruido hacia +Z (Altura 3D real: 86px) */
    .bm-3d-wall-left {
        position: absolute;
        left: 0;
        top: 0;
        bottom: 0;
        width: 86px;
        background: linear-gradient(to left, #F4F1EA 0%, #EAE5DC 58%, #0D4A3E 58%, #0D4A3E 82%, #C8C3B8 82%, #C8C3B8 100%);
        border-right: 4px solid #E5E1D8;
        transform-origin: left;
        transform: rotateY(-90deg);
        pointer-events: none;
    }

    /* Muro lateral derecho extruido hacia +Z (Altura 3D real: 86px) */
    .bm-3d-wall-right {
        position: absolute;
        right: 0;
        top: 0;
        bottom: 0;
        width: 86px;
        background: linear-gradient(to right, #F4F1EA 0%, #EAE5DC 58%, #0D4A3E 58%, #0D4A3E 82%, #C8C3B8 82%, #C8C3B8 100%);
        border-left: 4px solid #E5E1D8;
        transform-origin: right;
        transform: rotateY(90deg);
        pointer-events: none;
    }

    /* Fachada frontal exclusiva del bloque de áreas de servicio (220px derechos) */
    .bm-3d-wall-front {
        position: absolute;
        right: 0;
        width: 220px;
        bottom: 0;
        height: 86px;
        background: linear-gradient(to bottom, #E5E1D8 0%, #E5E1D8 8%, #EAE5DC 8%, #EAE5DC 56%, #0D4A3E 56%, #0D4A3E 82%, #C8C3B8 82%, #C8C3B8 100%);
        border-bottom: 2px solid #9CA3AF;
        transform-origin: bottom;
        transform: rotateX(-90deg);
        pointer-events: none;
        display: flex;
        align-items: flex-end;
        justify-content: space-around;
        padding: 0 12px;
        box-shadow: inset 0 -4px 10px rgba(0, 0, 0, 0.16);
    }

    .bm-3d-facade-window {
        width: 34px;
        height: 22px;
        margin-bottom: 34px;
        background: #15222E;
        border: 2px solid #3E4C59;
        border-radius: 2px;
        box-shadow: inset 0 0 6px rgba(255, 255, 255, 0.22);
    }

    .bm-3d-facade-door {
        position: relative;
        width: 22px;
        height: 46px;
        background: linear-gradient(180deg, #8D6E63 0%, #6D4C41 100%);
        border: 1.5px solid #4E342E;
        border-bottom: none;
        border-radius: 2px 2px 0 0;
    }
    .bm-3d-facade-door::after {
        content: '';
        position: absolute;
        right: 3px;
        top: 22px;
        width: 2px;
        height: 4px;
        background: #E0E0E0;
        border-radius: 1px;
    }

    /* Muro divisorio interior entre laboratorios extruido hacia +Z (58px para corte arquitectónico limpio en Nivel 3) */
    .bm-3d-partition-wall {
        position: absolute;
        right: 0;
        top: 0;
        bottom: 0;
        width: 58px;
        background: linear-gradient(to right, #F4F1EA 0%, #EAE5DC 60%, #0D4A3E 60%, #0D4A3E 82%, #C8C3B8 82%, #C8C3B8 100%);
        border-left: 3px solid #E5E1D8;
        transform-origin: right;
        transform: rotateY(90deg);
        pointer-events: none;
    }

    /* ===================================================================== */
    /* SALÓN / ESTRUCTURA 3D DE CADA LABORATORIO (NIVEL 2 Y NIVEL 3)         */
    /* Piso con textura/cuadrícula limpia de loseta ÚNICAMENTE en el salón   */
    /* ===================================================================== */
    .bm-3d-room {
        position: relative;
        height: 100%;
        transform-style: preserve-3d;
        transition: background-color 0.22s ease, box-shadow 0.22s ease, transform 0.22s ease;
        cursor: pointer;
        border-right: 2px solid #8A9399;
        background-color: #EDF2F7;
        background-image:
            linear-gradient(to right, rgba(100, 116, 139, 0.30) 1px, transparent 1px),
            linear-gradient(to bottom, rgba(100, 116, 139, 0.30) 1px, transparent 1px);
        background-size: 20px 20px;
        box-shadow: inset 0 10px 20px rgba(15, 23, 42, 0.12), inset 3px 0 8px rgba(15, 23, 42, 0.06);
    }
    .bm-3d-room:hover {
        background-color: #F1F5F9;
    }
    .bm-3d-room.is-selected {
        background-color: #F4F8FB;
        box-shadow:
            inset 0 0 0 2.5px #0D4A3E,
            inset 0 10px 22px rgba(15, 23, 42, 0.15);
    }

    /* ===================================================================== */
    /* NIVEL 2: VOLUMEN ARQUITECTÓNICO EXTERIOR 3D (PROPORCIONES REALES)     */
    /* Planta Baja: Techo liso de concreto gris claro (SIN ventanas/loseta)  */
    /* Planta Alta: Techo terracota del edificio (SIN ventanas encima)       */
    /* ===================================================================== */
    .bm-3d-lab-ext-box {
        position: absolute;
        inset: 0;
        transform-style: preserve-3d;
        pointer-events: auto;
        transition: opacity 0.28s ease, transform 0.28s cubic-bezier(0.22, 1, 0.36, 1);
    }

    /* En Nivel 3 (interior abierto), se retira por completo la cubierta exterior para mostrar el salón por dentro sin interferencia de clics 3D */
    .bm-3d-room.is-interior-open .bm-3d-lab-ext-box {
        opacity: 0;
        visibility: hidden;
        display: none;
        pointer-events: none;
        transform: translateZ(116px) scale(0.96);
    }

    /* Base común de techo 3D de laboratorio (Altura real 86px, SIN ventanas encima y SIN loseta) */
    .bm-3d-lab-ext-roof {
        position: absolute;
        inset: -1px;
        transform: translateZ(86px);
        transform-style: preserve-3d;
        border: 5px solid #E5E1D8;
        border-radius: 3px;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: space-between;
        padding: 14px 10px;
        transition: transform 0.22s cubic-bezier(0.22, 1, 0.36, 1), border-color 0.22s ease, box-shadow 0.22s ease;
    }

    /* Planta Baja (LAB 1 a LAB 5): Techo liso de concreto de primer piso (gris claro limpio, SIN ventanas y SIN loseta) */
    .bm-3d-lab-ext-roof--pb {
        background: linear-gradient(155deg, #EAECEF 0%, #D9E0E7 52%, #C9D2DC 100%);
        border-color: #F4F6F8;
        box-shadow:
            inset 0 0 0 1.5px #94A3B8,
            inset 0 12px 24px rgba(255, 255, 255, 0.45),
            0 18px 30px -8px rgba(15, 23, 42, 0.42);
    }

    /* Planta Alta (LAB 6 a LAB 10): Techo terracota liso igual al edificio principal (SIN ventanas encima y SIN loseta) */
    .bm-3d-lab-ext-roof--pa {
        background: linear-gradient(155deg, #C86446 0%, #B85236 55%, #9E4229 100%);
        border-color: #E5E1D8;
        box-shadow:
            inset 0 0 0 2px #8F3A22,
            inset 0 12px 24px rgba(255, 255, 255, 0.14),
            0 18px 30px -8px rgba(15, 23, 42, 0.48);
    }

    /* Resaltado al hacer hover sobre la estructura 3D de un laboratorio en Nivel 2 */
    .bm-3d-room:not(.is-interior-open):hover .bm-3d-lab-ext-roof {
        transform: translateZ(93px);
        border-color: #10B981;
        box-shadow:
            inset 0 0 0 2px #0D4A3E,
            0 0 0 3px rgba(16, 185, 129, 0.45),
            0 24px 36px -6px rgba(12, 59, 50, 0.55);
    }

    /* Fachada exterior frontal del laboratorio extruida hacia +Z (Altura 86px) */
    .bm-3d-lab-ext-front-wall {
        position: absolute;
        left: 0;
        right: 0;
        bottom: 0;
        height: 86px;
        transform-origin: bottom;
        transform: rotateX(-90deg);
        background: linear-gradient(
            to bottom,
            #E5E1D8 0%,
            #E5E1D8 8%,
            #EAE5DC 8%,
            #EAE5DC 56%,
            #0D4A3E 56%,
            #0D4A3E 82%,
            #C8C3B8 82%,
            #C8C3B8 100%
        );
        border-left: 1.5px solid #C8C3B8;
        border-right: 1.5px solid #C8C3B8;
        display: flex;
        align-items: flex-end;
        justify-content: space-between;
        padding: 0 12px;
        box-shadow: inset 0 -4px 10px rgba(0, 0, 0, 0.18);
    }

    /* Pared posterior exterior del laboratorio extruida hacia +Z (Altura 86px) */
    .bm-3d-lab-ext-back-wall {
        position: absolute;
        left: 0;
        right: 0;
        top: 0;
        height: 86px;
        transform-origin: top;
        transform: rotateX(-90deg) translateY(-86px);
        background: linear-gradient(
            to bottom,
            #E5E1D8 0%,
            #E5E1D8 8%,
            #EAE5DC 8%,
            #EAE5DC 56%,
            #0D4A3E 56%,
            #0D4A3E 82%,
            #C8C3B8 82%,
            #C8C3B8 100%
        );
        display: flex;
        align-items: flex-end;
        justify-content: space-around;
        padding: 0 14px;
    }

    /* Paredes laterales exteriores izquierda y derecha de cada salón en Nivel 2 (volumen 3D cerrado de 86px) */
    .bm-3d-lab-ext-side-left {
        position: absolute;
        left: 0;
        top: 0;
        bottom: 0;
        width: 86px;
        transform-origin: left;
        transform: rotateY(-90deg);
        background: linear-gradient(to left, #E5E1D8 0%, #EAE5DC 56%, #0D4A3E 56%, #0D4A3E 82%, #C8C3B8 82%, #C8C3B8 100%);
        pointer-events: none;
    }
    .bm-3d-lab-ext-side-right {
        position: absolute;
        right: 0;
        top: 0;
        bottom: 0;
        width: 86px;
        transform-origin: right;
        transform: rotateY(90deg);
        background: linear-gradient(to right, #E5E1D8 0%, #DFDAD0 56%, #0D4A3E 56%, #0D4A3E 82%, #BEB8AC 82%, #BEB8AC 100%);
        pointer-events: none;
    }

    .bm-3d-lab-ext-win {
        width: 36px;
        height: 24px;
        margin-bottom: 34px;
        background: linear-gradient(135deg, #283E52 0%, #15222E 75%);
        border: 2px solid #3E4C59;
        border-radius: 2px;
        position: relative;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.3);
    }
    .bm-3d-lab-ext-win::after {
        content: '';
        position: absolute;
        top: 0;
        bottom: 0;
        left: 50%;
        width: 1.5px;
        background: #3E4C59;
        transform: translateX(-50%);
    }

    .bm-3d-lab-ext-door {
        width: 24px;
        height: 50px;
        background: linear-gradient(180deg, #8D6E63 0%, #6D4C41 100%);
        border: 2px solid #4E342E;
        border-bottom: none;
        border-radius: 2px 2px 0 0;
        position: relative;
        box-shadow: 0 -1px 4px rgba(0, 0, 0, 0.25);
    }
    .bm-3d-lab-ext-door::before {
        content: '';
        position: absolute;
        top: 6px;
        left: 3px;
        right: 3px;
        height: 13px;
        background: #15222E;
        border: 1px solid #3E4C59;
    }
    .bm-3d-lab-ext-door::after {
        content: '';
        position: absolute;
        right: 3px;
        top: 26px;
        width: 2.5px;
        height: 4.5px;
        background: #E5E7EB;
        border-radius: 1px;
    }

    /* Rótulos superiores flotantes 3D sobre la cubierta de 86px */
    .bm-3d-billboard {
        position: absolute;
        top: 14px;
        left: 50%;
        transform: translateX(-50%) translateZ(106px) rotateX(-24deg);
        background: #1F2937;
        color: #FFFFFF;
        font-weight: 800;
        font-size: 11px;
        letter-spacing: 0.04em;
        padding: 4px 10px;
        border-radius: 6px;
        border: 1.5px solid #9CA3AF;
        box-shadow: 0 10px 20px -4px rgba(0, 0, 0, 0.6);
        white-space: nowrap;
        pointer-events: none;
        transition: transform 0.2s ease, background 0.2s ease, border-color 0.2s ease;
    }
    .bm-3d-room:hover .bm-3d-billboard,
    .bm-3d-room.is-selected .bm-3d-billboard {
        transform: translateX(-50%) translateZ(116px) rotateX(-24deg) scale(1.08);
        background: #0D4A3E;
        border-color: #A7F3D0;
        color: #FFFFFF;
        box-shadow: 0 14px 26px -4px rgba(0, 0, 0, 0.75);
    }

    /* ===================================================================== */
    /* NIVEL 3: INTERIOR 3D DEL LABORATORIO (PIZARRÓN, CAÑÓN, SILLAS Y 20 PCs)*/
    /* ===================================================================== */
    .bm-3d-room-interior {
        width: 100%;
        height: 100%;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        transform-style: preserve-3d;
        visibility: hidden;
        opacity: 0;
        pointer-events: none;
        position: relative;
        z-index: 20;
    }
    .bm-3d-room.is-interior-open .bm-3d-room-interior {
        visibility: visible;
        opacity: 1;
        pointer-events: auto;
    }

    /* Pizarrón acrílico 3D montado sobre la pared frontal interior (z = 22px a 64px) */
    .bm-3d-whiteboard {
        position: absolute;
        top: -8px;
        left: 10%;
        right: 10%;
        height: 42px;
        transform-origin: top;
        transform: translate3d(0, 2px, 22px) rotateX(-90deg) translateY(-42px);
        background: linear-gradient(180deg, #FFFFFF 0%, #F1F5F9 100%);
        border: 2.5px solid #334155;
        border-top: 4px solid #0D4A3E;
        border-radius: 2px;
        box-shadow: 0 4px 10px rgba(15, 23, 42, 0.32), inset 0 0 8px rgba(16, 185, 129, 0.12);
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 3px;
        pointer-events: none;
    }
    /* Bandeja inferior de plumones del pizarrón */
    .bm-3d-whiteboard::after {
        content: '';
        position: absolute;
        bottom: -3.5px;
        left: 16%;
        right: 16%;
        height: 3.5px;
        background: linear-gradient(90deg, #64748B 0%, #64748B 35%, #EF4444 35%, #EF4444 45%, #0284C7 48%, #0284C7 58%, #10B981 61%, #10B981 71%, #64748B 71%, #64748B 100%);
        border-radius: 1px;
    }
    .bm-3d-whiteboard-grid {
        width: 84%;
        height: 62%;
        border: 1px dashed rgba(13, 74, 62, 0.32);
        border-radius: 1.5px;
        background:
            repeating-linear-gradient(180deg, transparent 0px, transparent 5px, rgba(13, 74, 62, 0.12) 5px, rgba(13, 74, 62, 0.12) 6px),
            linear-gradient(90deg, rgba(16, 185, 129, 0.10) 0%, rgba(56, 189, 248, 0.08) 100%);
    }

    /* Proyector / Cañón 3D Interactivo suspendido al centro frente al pizarrón */
    .bm-3d-projector {
        position: absolute;
        top: 6px;
        left: 50%;
        transform: translateX(-50%) translateZ(44px);
        width: 34px;
        height: 19px;
        border-radius: 4px;
        background: linear-gradient(180deg, #FFFFFF 0%, #E2E8F0 100%);
        border: 1.5px solid #0D4A3E;
        box-shadow: 0 10px 16px rgba(15, 23, 42, 0.38), 0 2.5px 0 #334155;
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 0 4px;
        cursor: pointer;
        z-index: 45;
        transition: transform 0.16s cubic-bezier(0.22, 1, 0.36, 1), box-shadow 0.16s ease, border-color 0.16s ease;
    }
    .bm-3d-projector:hover {
        transform: translateX(-50%) translateZ(50px) scale(1.18);
        border-color: #10B981;
        box-shadow: 0 14px 22px rgba(12, 59, 50, 0.55), 0 0 0 2.5px rgba(16, 185, 129, 0.45);
    }
    /* Lente óptico frontal del cañón mirando hacia el pizarrón */
    .bm-3d-projector::before {
        content: '';
        position: absolute;
        top: -4px;
        left: 50%;
        transform: translateX(-50%);
        width: 10px;
        height: 4px;
        border-radius: 2px 2px 0 0;
        background: #0F172A;
        border: 1px solid #38BDF8;
    }
    /* Haz de proyección luminoso hacia el pizarrón cuando el cañón está activo */
    .bm-3d-projector.is-canon-active::after {
        content: '';
        position: absolute;
        top: -16px;
        left: 50%;
        transform: translateX(-50%);
        width: 56px;
        height: 13px;
        background: linear-gradient(180deg, rgba(56, 189, 248, 0.34) 0%, rgba(16, 185, 129, 0.12) 100%);
        clip-path: polygon(8% 0%, 92% 0%, 62% 100%, 38% 100%);
        pointer-events: none;
    }
    .bm-3d-projector-led {
        width: 5px;
        height: 5px;
        border-radius: 999px;
        flex-shrink: 0;
    }
    .bm-3d-projector.is-canon-active .bm-3d-projector-led {
        background: #10B981;
        box-shadow: 0 0 6px #10B981;
    }
    .bm-3d-projector.is-canon-inactive .bm-3d-projector-led {
        background: #EF4444;
        box-shadow: 0 0 5px #EF4444;
    }
    .bm-3d-projector-tag {
        font-family: 'JetBrains Mono', ui-monospace, monospace;
        font-size: 6px;
        font-weight: 900;
        color: #0C3B32;
        letter-spacing: -0.03em;
        line-height: 1;
        pointer-events: none;
    }

    /* Desactiva hit-testing 3D mientras el usuario orbita la escena */
    .bm-3d-stage.is-dragging .bm-3d-rig,
    .bm-3d-stage.is-dragging .bm-3d-rig * {
        pointer-events: none !important;
        transition: none !important;
    }

    /* Plano elevado único por bloque de mesas */
    .bm-3d-desks-plane {
        position: relative;
        z-index: 25;
        transform: translateZ(9px);
        transform-style: preserve-3d;
        pointer-events: auto;
        backface-visibility: hidden;
    }

    /* Mobiliario compartido/instanciado: Mesas 3D con tablero laminado claro y estructura metálica antracita */
    .bm-3d-desk-unit {
        position: relative;
        z-index: 30;
        width: 25px;
        height: 19px;
        margin: 0 auto 7px auto;
        border-radius: 3px;
        background: linear-gradient(180deg, #F8FAFC 0%, #E2E8F0 100%);
        border: 1px solid #475569;
        box-shadow: 0 2.5px 0 #1E293B, 0 4px 7px rgba(15, 23, 42, 0.24);
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 1px 2px;
        cursor: pointer;
        pointer-events: auto;
        backface-visibility: hidden;
        transition: transform 0.14s cubic-bezier(0.22, 1, 0.36, 1), border-color 0.14s ease, box-shadow 0.14s ease;
    }
    .bm-3d-desk-unit::after {
        content: '';
        position: absolute;
        inset: -3px;
    }
    .bm-3d-desk-unit:hover,
    .bm-3d-desk-unit.is-pc-active {
        transform: translateY(-3px) scale(1.25);
        z-index: 40;
        border-color: #0D4A3E;
        box-shadow: 0 6px 14px rgba(12, 59, 50, 0.45);
    }

    /* Silla ergonómica 3D colocada frente a cada estación de cómputo */
    .bm-3d-chair {
        position: absolute;
        bottom: -7px;
        left: 50%;
        transform: translateX(-50%);
        width: 12px;
        height: 5.5px;
        border-radius: 2px 2px 3.5px 3.5px;
        background: linear-gradient(180deg, #334155 0%, #0F172A 100%);
        border: 1px solid #475569;
        border-bottom: 2px solid #0D4A3E;
        box-shadow: 0 2px 3px rgba(15, 23, 42, 0.35);
        pointer-events: none;
    }

    .bm-3d-workstation-main {
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 1px;
        pointer-events: none;
    }

    /* Monitor 3D Estilizado y Nítido sobre la mesa (bisel fino oscuro + pantalla luminosa + base) */
    .bm-3d-monitor {
        position: relative;
        width: 15.5px;
        height: 10.5px;
        border-radius: 2px;
        border: 1.5px solid #0F172A;
        font-family: 'JetBrains Mono', ui-monospace, SFMono-Regular, Menlo, monospace;
        font-size: 6.4px;
        font-weight: 900;
        letter-spacing: -0.03em;
        display: flex;
        align-items: center;
        justify-content: center;
        line-height: 1;
        backface-visibility: hidden;
    }
    /* Cuello/soporte inferior del monitor 3D */
    .bm-3d-monitor::after {
        content: '';
        position: absolute;
        bottom: -2px;
        left: 50%;
        transform: translateX(-50%);
        width: 4.5px;
        height: 1.5px;
        background: #0F172A;
        border-radius: 1px;
    }

    /* Verde (#10B981): PC Disponible */
    .bm-3d-monitor.is-disponible,
    .bm-3d-monitor.is-libre {
        background: linear-gradient(165deg, #6EE7B7 0%, #10B981 55%, #059669 100%);
        color: #022C22;
        box-shadow: 0 0 6px rgba(16, 185, 129, 0.9), inset 0 1px 1.5px rgba(255, 255, 255, 0.55);
    }

    /* Ámbar (#F59E0B): PC Ocupada */
    .bm-3d-monitor.is-ocupado,
    .bm-3d-monitor.is-ocupada,
    .bm-3d-monitor.is-reservado {
        background: linear-gradient(165deg, #FDE68A 0%, #F59E0B 55%, #D97706 100%);
        color: #451A03;
        box-shadow: 0 0 6px rgba(245, 158, 11, 0.9), inset 0 1px 1.5px rgba(255, 255, 255, 0.55);
    }

    /* Rojo (#EF4444): PC No disponible / Avería */
    .bm-3d-monitor.is-mantenimiento {
        background: linear-gradient(165deg, #FCA5A5 0%, #EF4444 55%, #DC2626 100%);
        color: #FFFFFF;
        box-shadow: 0 0 6px rgba(239, 68, 68, 0.9), inset 0 1px 1.5px rgba(255, 255, 255, 0.45);
    }

    /* Teclado minimalista alineado frente al monitor */
    .bm-3d-keyboard {
        width: 12px;
        height: 2.5px;
        margin-top: 1px;
        border-radius: 1px;
        background: linear-gradient(90deg, #1E293B 0%, #334155 75%, #0F172A 100%);
        border-top: 0.5px solid #94A3B8;
    }

    /* Gabinete / Torre Workstation con LED de encendido */
    .bm-3d-tower {
        width: 4px;
        height: 12.5px;
        border-radius: 1.5px;
        background: linear-gradient(180deg, #1E293B 0%, #0F172A 100%);
        border: 1px solid #334155;
        position: relative;
        pointer-events: none;
    }
    .bm-3d-tower::after {
        content: '';
        position: absolute;
        top: 2px;
        left: 50%;
        transform: translateX(-50%);
        width: 1.6px;
        height: 1.6px;
        border-radius: 999px;
        background: #38BDF8;
    }

    /* ===================================================================== */
    /* TARJETA FLOTANTE COMPLETA EN EL PUNTERO (NIVEL 2 · AJUSTE DE BORDES)  */
    /* ===================================================================== */
    #bm-3d-lab-hover-card {
        position: absolute;
        left: 0;
        top: 0;
        z-index: 95;
        pointer-events: none;
        width: 320px;
        max-width: calc(100% - 20px);
        padding: 12px 14px;
        border-radius: 16px;
        background: rgba(255, 255, 255, 0.97);
        backdrop-filter: blur(12px);
        color: #0C3B32;
        border: 1.5px solid #10B981;
        box-shadow: 0 22px 44px -10px rgba(12, 59, 50, 0.35);
        opacity: 0;
        transform: translate3d(0, 4px, 0) scale(0.97);
        transition: opacity 0.12s ease, transform 0.12s ease;
    }
    #bm-3d-lab-hover-card.is-visible {
        opacity: 1;
        transform: translate3d(0, 0, 0) scale(1);
    }
    html[data-theme="dark"] #bm-3d-lab-hover-card {
        background: rgba(17, 34, 29, 0.96);
        color: #E8F5F1;
        border-color: #10B981;
    }

    /* ===================================================================== */
    /* VISTA EXTERIOR 3D WEBGL SÓLIDA DEL CAMPUS Y EDIFICIO UNIVERSITARIO    */
    /* ===================================================================== */
    .bm-ext-transition {
        transition: opacity 0.32s cubic-bezier(0.22, 1, 0.36, 1);
    }

    #bm-3d-exterior-container {
        position: absolute;
        inset: 0;
        width: 100%;
        height: 100%;
        z-index: 5;
        overflow: hidden;
        user-select: none;
        -webkit-user-select: none;
        touch-action: none;
        -ms-touch-action: none;
    }

    #bm-ext-webgl-canvas {
        display: block;
        width: 100%;
        height: 100%;
        outline: none;
        user-select: none;
        -webkit-user-select: none;
        -webkit-tap-highlight-color: transparent;
        touch-action: none;
        -ms-touch-action: none;
    }

    .bm-ext-bottom-badge {
        position: absolute;
        left: 50%;
        bottom: 16px;
        transform: translateX(-50%);
        z-index: 12;
        background: rgba(255, 255, 255, 0.94);
        color: #0C3B32;
        padding: 7px 14px;
        border-radius: 999px;
        border: 1.5px solid #A7F3D0;
        box-shadow: 0 10px 24px rgba(27, 28, 24, 0.14);
        max-width: calc(100% - 24px);
        white-space: normal;
        text-align: center;
        pointer-events: none;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        font-size: 11px;
        font-weight: 800;
        backdrop-filter: blur(8px);
    }

    #bm-ext-cursor-tooltip {
        position: absolute;
        left: 0;
        top: 0;
        z-index: 90;
        pointer-events: none;
        padding: 8px 14px;
        border-radius: 12px;
        background: #0C3B32;
        color: #ffffff;
        border: 1.5px solid #A7F3D0;
        box-shadow: 0 12px 28px rgba(0, 0, 0, 0.28);
        font-size: 12px;
        font-weight: 800;
        display: flex;
        align-items: center;
        gap: 8px;
        opacity: 0;
        transform: translate3d(0, 4px, 0) scale(0.96);
        transition: opacity 0.12s ease, transform 0.12s ease;
    }
    #bm-ext-cursor-tooltip.is-visible {
        opacity: 1;
        transform: translate3d(0, 0, 0) scale(1);
    }
</style>

<section class="w-full">
    <div class="rounded-2xl border border-[#DCEAE5] overflow-hidden relative shadow-sm bg-white">

        {{-- ── LIENZO 3D INTERACTIVO CON CONTROLES FLOTANTES GLASSMORPHISM ── --}}
        <div id="bm-3d-viewport" class="bm-3d-stage min-h-[560px] sm:min-h-[620px] flex flex-col items-center justify-center pt-16 pb-10 px-4 cursor-grab active:cursor-grabbing">
            <div class="bm-3d-ground-grid"></div>

            {{-- Controles Flotantes Minimalistas con Glassmorphism sobre el Lienzo 3D --}}
            <div class="absolute top-4 left-4 right-4 z-20 flex flex-wrap items-center justify-between gap-3 pointer-events-none">
                {{-- Barra Glassmorphism de Vistas: Exterior | Planta Baja | Planta Alta | Centrar cámara --}}
                <div class="pointer-events-auto inline-flex flex-wrap items-center gap-1.5 p-1.5 bg-white/85 backdrop-blur-md shadow-lg rounded-full border border-[#DCEAE5]/90">
                    <button type="button"
                            id="btn-3d-exterior"
                            onclick="window.LabTI3D.showExterior()"
                            class="px-3.5 py-1.5 rounded-full text-xs font-extrabold transition cursor-pointer inline-flex items-center gap-1.5 bg-[#0D4A3E] text-white shadow-xs">
                        <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M3 21h18"/><path d="M5 21V7l7-4 7 4v14"/><path d="M9 21v-4a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2v4"/></svg>
                        <span id="btn-3d-exterior-label">Exterior</span>
                    </button>

                    <button type="button"
                            id="btn-3d-pb"
                            onclick="window.LabTI3D.setFloor('pb')"
                            class="px-3.5 py-1.5 rounded-full text-xs font-extrabold transition cursor-pointer inline-flex items-center gap-1.5 text-[#526E68] hover:text-[#0C3B32] hover:bg-white/70">
                        <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M12 2L2 7l10 5 10-5-10-5z"/><path d="M2 17l10 5 10-5"/></svg>
                        <span>Planta Baja</span>
                    </button>

                    <button type="button"
                            id="btn-3d-pa"
                            onclick="window.LabTI3D.setFloor('pa')"
                            class="px-3.5 py-1.5 rounded-full text-xs font-extrabold transition cursor-pointer inline-flex items-center gap-1.5 text-[#526E68] hover:text-[#0C3B32] hover:bg-white/70">
                        <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M12 2L2 7l10 5 10-5-10-5z"/><path d="M2 12l10 5 10-5"/><path d="M2 17l10 5 10-5"/></svg>
                        <span>Planta Alta</span>
                    </button>

                    <span class="w-px h-4 bg-[#DCEAE5] mx-0.5"></span>

                    <button type="button"
                            id="btn-3d-center"
                            onclick="window.LabTI3D.centerCamera()"
                            title="Centrar cámara"
                            class="px-3.5 py-1.5 rounded-full text-xs font-extrabold transition cursor-pointer inline-flex items-center gap-1.5 text-[#0D4A3E] hover:bg-white/80">
                        <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="12" cy="12" r="3"/><path d="M12 2v3m0 14v3M2 12h3m14 0h3"/></svg>
                        <span>Centrar cámara</span>
                    </button>
                </div>

                {{-- Controles derechos: Retorno de Nivel 3 + Simbología compacta Glassmorphism --}}
                <div class="flex flex-wrap items-center gap-2">
                    <button type="button"
                            id="btn-floating-back-level2"
                            onclick="window.LabTI3D.closeLabCard()"
                            class="hidden pointer-events-auto px-4 py-1.5 rounded-full border border-[#A7F3D0] bg-[#0D4A3E] hover:bg-[#09352C] text-white text-xs font-extrabold shadow-lg transition cursor-pointer inline-flex items-center gap-1.5">
                        <svg class="w-3.5 h-3.5 text-[#6EE7B7]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><path d="M19 12H5M12 19l-7-7 7-7"/></svg>
                        <span>Volver a laboratorios</span>
                    </button>

                    <div class="pointer-events-auto inline-flex items-center gap-3 px-3.5 py-1.5 bg-white/85 backdrop-blur-md shadow-lg rounded-full border border-[#DCEAE5]/90 text-[11px] font-extrabold text-[#0C3B32]">
                        <span class="inline-flex items-center gap-1.5" title="Equipos disponibles">
                            <span class="w-2 h-2 rounded-full bg-[#10B981]"></span>
                            <span class="text-[#047857] hidden sm:inline">Equipos disponibles:</span>
                            <span class="font-mono text-[#047857]" data-total-count="disponible">{{ $totales3d['disponible'] ?? 88 }}</span>
                        </span>
                        <span class="inline-flex items-center gap-1.5" title="Equipos ocupados">
                            <span class="w-2 h-2 rounded-full bg-[#F59E0B]"></span>
                            <span class="font-mono text-[#B45309]" data-total-count="ocupado">{{ $totales3d['ocupado'] ?? 96 }}</span>
                        </span>
                        <span class="inline-flex items-center gap-1.5" title="Equipos en revisión">
                            <span class="w-2 h-2 rounded-full bg-[#EF4444]"></span>
                            <span class="font-mono text-[#BE123C]" data-total-count="mantenimiento">{{ $totales3d['mantenimiento'] ?? 16 }}</span>
                        </span>
                    </div>
                </div>
            </div>

            {{-- Tooltip flotante que sigue al cursor al pasar sobre el edificio 3D en Nivel 1 --}}
            <div id="bm-ext-cursor-tooltip" role="tooltip">
                <span class="w-2.5 h-2.5 rounded-full bg-[#10B981] shadow-[0_0_8px_#10B981]"></span>
                <span id="bm-ext-tooltip-text">Clic para explorar Laboratorios</span>
            </div>

            {{-- Tarjeta Flotante Completa en Hover sobre la estructura 3D de un Laboratorio en Nivel 2 (Nunca se corta abajo) --}}
            <div id="bm-3d-lab-hover-card" role="tooltip">
                <div class="flex items-start justify-between gap-2 pb-2.5 mb-2.5 border-b border-[#DCEAE5]">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <span id="bm-hov-code" class="px-2.5 py-0.5 rounded-md font-mono text-xs font-black bg-[#0D4A3E] text-white">LAB 1 · L-01</span>
                            <span id="bm-hov-floor" class="px-2 py-0.5 rounded-md text-[10.5px] font-bold bg-[#F8FBFA] text-[#526E68] border border-[#DCEAE5]">Planta Baja</span>
                            <span id="bm-hov-canon" class="px-2 py-0.5 rounded-md text-[10.5px] font-extrabold bg-[#ECFDF5] text-[#047857] border border-[#A7F3D0]">Cañón 4K Activo</span>
                        </div>
                        <p id="bm-hov-name" class="text-xs font-black text-[#0C3B32] leading-snug mt-1.5">Redes Cisco y Telecomunicaciones</p>
                    </div>
                </div>

                {{-- Clase / Sesión Activa y Docente --}}
                <div class="p-2.5 rounded-xl bg-[#F8FBFA] border border-[#DCEAE5] mb-2.5 space-y-0.5 text-[11px]">
                    <div class="flex items-center justify-between gap-2">
                        <span id="bm-hov-session-badge" class="text-[9.5px] font-extrabold uppercase tracking-wider text-[#0D4A3E]">Sesión Actual</span>
                        <span id="bm-hov-grupo" class="font-mono text-[10.5px] font-extrabold text-[#B45309]">SGLTI-RED-401</span>
                    </div>
                    <p id="bm-hov-materia" class="font-extrabold text-[#0C3B32] truncate">Conmutación y Enrutamiento</p>
                    <p id="bm-hov-docente" class="text-[10.5px] font-semibold text-[#526E68] truncate">Dr. Fernando Morales</p>
                </div>

                {{-- Capacidad Total y Conteo Exacto de PCs (Disponibles, Ocupadas, En Revisión/Falla) --}}
                <div class="grid grid-cols-4 gap-1.5 mb-2.5 text-center">
                    <div class="p-1.5 rounded-xl border border-[#DCEAE5] bg-[#F8FBFA]">
                        <span id="bm-hov-cap" class="font-mono text-sm font-black block leading-none text-[#0C3B32]">20</span>
                        <span class="text-[8.5px] font-extrabold uppercase text-[#526E68] mt-1 block">Capacidad</span>
                    </div>
                    <div class="p-1.5 rounded-xl border border-[#A7F3D0] bg-[#ECFDF5]">
                        <span id="bm-hov-free" class="font-mono text-sm font-black block leading-none text-[#047857]">18</span>
                        <span class="text-[8px] font-extrabold uppercase text-[#047857] mt-1 block">Equipos disp.</span>
                    </div>
                    <div class="p-1.5 rounded-xl border border-[#FDE68A] bg-[#FFFBEB]">
                        <span id="bm-hov-busy" class="font-mono text-sm font-black block leading-none text-[#B45309]">2</span>
                        <span class="text-[8.5px] font-extrabold uppercase text-[#B45309] mt-1 block">Ocup.</span>
                    </div>
                    <div class="p-1.5 rounded-xl border border-[#FECDD3] bg-[#FFF1F2]">
                        <span id="bm-hov-down" class="font-mono text-sm font-black block leading-none text-[#BE123C]">0</span>
                        <span class="text-[8.5px] font-extrabold uppercase text-[#BE123C] mt-1 block">Revisión</span>
                    </div>
                </div>

                {{-- Software Principal Instalado --}}
                <div class="space-y-1">
                    <div class="flex items-center justify-between text-[9.5px] font-extrabold uppercase tracking-wider text-[#526E68]">
                        <span>Software Principal</span>
                        <span id="bm-hov-hours" class="font-mono text-[#047857]">6h libres hoy</span>
                    </div>
                    <div id="bm-hov-software" class="flex flex-wrap gap-1"></div>
                </div>

                <div class="mt-2.5 pt-2 border-t border-[#DCEAE5] flex items-center justify-between text-[10px] font-extrabold text-[#0D4A3E]">
                    <span>Clic para abrir interior 3D del salón (20 PCs)</span>
                    <span>&rarr;</span>
                </div>
            </div>

            {{-- ── NIVEL 1: VISTA EXTERIOR 3D SÓLIDA (WEBGL Z-BUFFER) DEL CAMPUS Y EDIFICIO UNIVERSITARIO ── --}}
            <div id="bm-3d-exterior-container" class="bm-ext-transition">
                <canvas id="bm-ext-webgl-canvas" aria-label="Campus Universitario y Edificio de Laboratorios en 3D"></canvas>
                <div class="bm-ext-bottom-badge">
                    <span class="w-2.5 h-2.5 rounded-full bg-[#10B981]"></span>
                    <span>Clic sobre el edificio principal para abrir Laboratorios y Salones (10 Labs · 200 PCs)</span>
                </div>
            </div>

            {{-- ── NIVEL 2 (ESTRUCTURAS 3D CON TECHO) Y NIVEL 3 (INTERIOR 3D DEL SALÓN CON MESAS Y 20 PCs) ── --}}
            <div id="bm-3d-scene-container" class="hidden space-y-16 bm-ext-transition" style="transform-style: preserve-3d;">
                @foreach([
                    ['key' => 'pb', 'titulo' => 'PLANTA BAJA', 'labs' => $plantaBajaLabs, 'util' => 'C.E / S.E'],
                    ['key' => 'pa', 'titulo' => 'PLANTA ALTA', 'labs' => $plantaAltaLabs, 'util' => 'SITE IDF'],
                ] as $idxFloor => $piso)
                    <div id="bm-3d-floor-{{ $piso['key'] }}"
                         class="bm-3d-rig {{ $piso['key'] === 'pa' ? 'hidden' : '' }}"
                         style="transform: translate3d(0px, 0px, 0px) rotateX(50deg) rotateZ(-14deg) scale(0.95);">

                        <div class="bm-3d-terracotta"></div>
                        <div class="bm-3d-concrete-pad"></div>

                        <div class="bm-3d-building-shell flex">
                            <div class="bm-3d-wall-back"></div>
                            <div class="bm-3d-wall-left"></div>
                            <div class="bm-3d-wall-right"></div>

                            @foreach($piso['labs'] as $labIdx => $lab)
                                @php
                                    $libresRoom = (int)($lab['libres'] ?? $lab['conteo']['disponible'] ?? 0);
                                    $ocupRoom   = (int)($lab['ocupadas'] ?? $lab['conteo']['ocupado'] ?? 0);
                                    $mantRoom   = (int)($lab['mantenimiento'] ?? $lab['conteo']['mantenimiento'] ?? 0);
                                    $totalRoom  = (int)($lab['total'] ?? count($lab['pcs'] ?? []) ?: 20);
                                    $enClaseRoom = !empty($lab['en_sesion_docente']);
                                    $dotRoom = $enClaseRoom ? '#F59E0B' : ($mantRoom > 4 ? '#EF4444' : '#10B981');
                                    $roofVariantCls = $piso['key'] === 'pb' ? 'bm-3d-lab-ext-roof--pb' : 'bm-3d-lab-ext-roof--pa';
                                    $roofFootTextCls = $piso['key'] === 'pb' ? 'text-[#334155]' : 'text-[#FFFBEB]';
                                @endphp
                                <div class="bm-3d-room flex-1 px-2 pt-2 pb-1.5 flex flex-col justify-between"
                                     data-3d-lab-id="{{ $lab['id'] }}"
                                     data-3d-lab-idx="{{ $labIdx }}">

                                    <div class="bm-3d-partition-wall"></div>

                                    {{-- Rótulo superior flotante 3D --}}
                                    <div class="bm-3d-billboard">
                                        {{ $lab['etiqueta_mapa'] }} · {{ $lab['codigo'] }}
                                    </div>

                                    {{-- ============================================================= --}}
                                    {{-- NIVEL 2: VOLUMEN 3D REAL DE SALÓN (SIN VENTANAS EN EL TECHO)  --}}
                                    {{-- PB: Concreto gris claro liso | PA: Terracota del edificio     --}}
                                    {{-- ============================================================= --}}
                                    <div class="bm-3d-lab-ext-box">
                                        <div class="bm-3d-lab-ext-side-left"></div>
                                        <div class="bm-3d-lab-ext-side-right"></div>

                                        {{-- Fachada exterior frontal con franja verde #0D4A3E, 2 ventanas y puerta de acceso --}}
                                        <div class="bm-3d-lab-ext-front-wall">
                                            <div class="bm-3d-lab-ext-win"></div>
                                            <div class="bm-3d-lab-ext-door"></div>
                                            <div class="bm-3d-lab-ext-win"></div>
                                        </div>

                                        {{-- Pared exterior posterior con franja verde #0D4A3E y ventanas en muro --}}
                                        <div class="bm-3d-lab-ext-back-wall">
                                            <div class="bm-3d-lab-ext-win"></div>
                                            <div class="bm-3d-lab-ext-win"></div>
                                        </div>

                                        {{-- Cubierta / Techo liso sin ventanas ni loseta --}}
                                        <div class="bm-3d-lab-ext-roof {{ $roofVariantCls }}">
                                            <div class="w-full flex items-center justify-between px-1">
                                                <span class="w-2.5 h-2.5 rounded-full" style="background: {{ $dotRoom }}; box-shadow: 0 0 8px {{ $dotRoom }};"></span>
                                                <span class="px-2 py-0.5 rounded bg-[#1F2937]/85 text-[#F8FAFC] font-mono text-[9px] font-extrabold border border-[#9CA3AF]/60">
                                                    {{ $libresRoom }}/{{ $totalRoom }} EQUIPOS DISP.
                                                </span>
                                            </div>

                                            <div class="w-full flex items-center justify-between px-1 text-[9px] font-mono font-extrabold {{ $roofFootTextCls }}">
                                                <span>{{ $lab['codigo'] }}</span>
                                                <span>{{ !empty($lab['canon']) ? 'CAÑÓN 4K' : 'S/CAÑÓN' }}</span>
                                            </div>
                                        </div>
                                    </div>

                                    {{-- ============================================================= --}}
                                    {{-- NIVEL 3: CONTENEDOR LIGERO (SE INSTANCIA BAJO DEMANDA A 60 FPS)--}}
                                    {{-- ============================================================= --}}
                                    <div class="bm-3d-room-interior" data-interior-lab="{{ $lab['id'] }}"></div>
                                </div>
                            @endforeach

                            {{-- ÁREA DE SERVICIO 1: ESCALERAS CENTRALES (70px, SIN loseta) --}}
                            <div class="relative w-[70px] h-full bg-[#2D3748] p-2 flex flex-col justify-between border-l-2 border-[#4A5568]"
                                 style="transform-style: preserve-3d;">
                                <div class="bm-3d-billboard" style="background: #1F2937; border-color: #9CA3AF; font-size: 8.5px; padding: 3px 7px; color: #FFFFFF;">
                                    ESCALERAS
                                </div>
                                <div class="space-y-1.5 my-auto pt-4" style="transform: translateZ(12px);">
                                    @for($s = 0; $s < 5; $s++)
                                        <div class="h-2 rounded-xs bg-[#4A5568] border border-[#64748B] shadow-xs"></div>
                                    @endfor
                                </div>
                                <div class="text-[8.5px] font-mono font-bold text-center text-[#9CA3AF]">NIVEL {{ $piso['key'] === 'pb' ? '1' : '2' }}</div>
                            </div>

                            {{-- ÁREA DE SERVICIO 2: SANITARIOS Y SERVICIOS (62px, SIN loseta) --}}
                            <div class="relative w-[62px] h-full bg-[#CBD5E1] p-1.5 flex flex-col justify-between border-l-2 border-[#94A3B8]"
                                 style="transform-style: preserve-3d;">
                                <div class="bm-3d-billboard" style="background: #1F2937; border-color: #9CA3AF; font-size: 8.5px; padding: 3px 7px; color: #FFFFFF;">
                                    WC
                                </div>
                                <div class="grid grid-cols-2 gap-1 my-auto pt-4" style="transform: translateZ(12px);">
                                    <div class="h-9 rounded bg-[#475569] border border-[#64748B] flex items-center justify-center text-[8.5px] font-bold text-white">H</div>
                                    <div class="h-9 rounded bg-[#475569] border border-[#64748B] flex items-center justify-center text-[8.5px] font-bold text-white">M</div>
                                </div>
                                <div class="text-[8px] font-mono text-center text-[#475569] font-bold">ASEO</div>
                            </div>

                            {{-- ÁREA DE SERVICIO 3: SITE IDF / SERVIDORES (88px, SIN loseta) --}}
                            <div class="relative w-[88px] h-full bg-[#4A5568] p-2 flex flex-col items-center justify-center border-l-2 border-[#334155]"
                                 style="transform-style: preserve-3d;">
                                <div class="bm-3d-billboard" style="background: #1F2937; border-color: #9CA3AF; font-size: 8.5px; padding: 3px 7px; color: #FFFFFF;">
                                    {{ $piso['util'] }}
                                </div>
                                <div class="grid grid-cols-2 gap-2 mb-3 mt-4" style="transform: translateZ(14px);">
                                    <div class="w-7 h-6 rounded bg-[#111827] border border-[#374151] shadow-md flex items-center justify-center">
                                        <span class="w-1.5 h-1.5 rounded-full bg-[#9CA3AF] shadow-[0_0_6px_#9CA3AF]"></span>
                                    </div>
                                    <div class="w-7 h-6 rounded bg-[#111827] border border-[#374151] shadow-md flex items-center justify-center">
                                        <span class="w-1.5 h-1.5 rounded-full bg-[#9CA3AF] shadow-[0_0_6px_#9CA3AF]"></span>
                                    </div>
                                </div>
                                <div class="w-14 h-9 rounded-md bg-[#111827] border-2 border-[#374151] shadow-lg flex items-center justify-center"
                                     style="transform: translateZ(18px);">
                                    <span class="w-9 h-2.5 rounded-xs bg-[#374151] border border-[#4B5563]"></span>
                                </div>
                            </div>

                            {{-- Fachada frontal para el bloque de servicios --}}
                            <div class="bm-3d-wall-front">
                                <div class="bm-3d-facade-window"></div>
                                <div class="bm-3d-facade-door"></div>
                                <div class="bm-3d-facade-window"></div>
                            </div>
                        </div>

                        <div class="absolute -right-4 bottom-4 px-4 py-1.5 rounded-xl bg-[#1F2937] text-white font-extrabold text-xs tracking-wider uppercase shadow-xl border-2 border-[#9CA3AF]"
                             style="transform: translateZ(106px) rotateX(-22deg);">
                            {{ $piso['titulo'] }}
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- ── FICHA DESPLEGABLE DEL LABORATORIO SELECCIONADO EN EL MODELO 3D (NIVEL 3) ── --}}
        <div id="bm-3d-selected-lab-panel" class="hidden border-t border-[#DCEAE5] bg-white p-4 sm:p-6 space-y-4">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 pb-3.5 border-b border-[#DCEAE5]">
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <span id="bm-sel-code" class="px-3 py-1 rounded-lg bg-[#0D4A3E] text-white font-mono text-xs font-black">LAB 1 · L-01</span>
                        <span id="bm-sel-floor" class="px-2.5 py-0.5 rounded-md bg-[#F8FBFA] text-[#526E68] border border-[#DCEAE5] text-[11px] font-extrabold">Planta Baja</span>
                        <button type="button" id="bm-sel-canon-btn" class="px-2.5 py-0.5 rounded-md bg-[#ECFDF5] text-[#047857] border border-[#A7F3D0] text-[11px] font-extrabold cursor-pointer hover:opacity-90 transition">
                            Cañón 4K Activo
                        </button>
                        <span id="bm-sel-session-badge" class="px-2.5 py-0.5 rounded-md bg-[#ECFDF5] text-[#047857] border border-[#A7F3D0] text-[11px] font-extrabold">
                            Práctica Libre Abierta
                        </span>
                    </div>
                    <h3 id="bm-sel-name" class="text-base sm:text-lg font-black text-[#0C3B32] mt-1.5">Redes Cisco y Telecomunicaciones</h3>
                    <p class="text-xs text-[#526E68] mt-0.5">
                        <strong class="text-[#0D4A3E]">Interacción 3D activa:</strong> Haz clic sobre cualquiera de las <strong class="text-[#0C3B32]">20 computadoras (PC-01 a PC-20)</strong> o en el <strong class="text-[#0C3B32]">cañón</strong> dentro del salón 3D superior para abrir su ficha técnica.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2 shrink-0">
                    <a id="bm-sel-request-link"
                       href="{{ url('/salas/L-01/peticiones') }}"
                       class="px-4 py-2 rounded-xl bg-[#0D4A3E] hover:bg-[#09352C] text-white text-xs font-black inline-flex items-center gap-1.5 transition shadow-xs">
                        <svg class="w-3.5 h-3.5 text-[#6EE7B7]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                        <span>Solicitar laboratorio</span>
                    </a>
                    <button type="button"
                            id="bm-sel-open-grid-btn"
                            class="px-3.5 py-2 rounded-xl border border-[#DCEAE5] bg-[#F8FBFA] hover:bg-[#EFF7F4] text-[#0C3B32] text-xs font-extrabold inline-flex items-center gap-1.5 cursor-pointer transition">
                        <svg class="w-3.5 h-3.5 text-[#0D4A3E]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>
                        <span>Ver 20 equipos en cuadrícula</span>
                    </button>
                    <a id="bm-sel-detail-link"
                       href="{{ url('/salas/L-01') }}"
                       class="px-3.5 py-2 rounded-xl border border-[#DCEAE5] bg-white hover:bg-[#F8FBFA] text-[#526E68] hover:text-[#0C3B32] text-xs font-bold inline-flex items-center gap-1 transition">
                        <span>Ficha de sala</span>
                        <span>&rarr;</span>
                    </a>
                    <button type="button"
                            onclick="window.LabTI3D.closeLabCard()"
                            class="px-3 py-2 rounded-xl border border-[#DCEAE5] bg-white hover:bg-[#FFF1F2] text-[#526E68] hover:text-[#BE123C] text-xs font-extrabold cursor-pointer transition"
                            title="Cerrar vista interior del laboratorio">
                        &times; Cerrar
                    </button>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-12 gap-4 text-xs">
                {{-- Contadores de Equipos --}}
                <div class="md:col-span-5 grid grid-cols-2 sm:grid-cols-4 gap-2">
                    <div class="p-2.5 rounded-xl border border-[#A7F3D0] bg-[#ECFDF5] text-center">
                        <span id="bm-sel-free" class="font-mono text-base font-black text-[#047857] block leading-none">18</span>
                        <span class="text-[9.5px] font-extrabold uppercase text-[#047857] mt-1 block">Equipos disponibles</span>
                    </div>
                    <div class="p-2.5 rounded-xl border border-[#FDE68A] bg-[#FFFBEB] text-center">
                        <span id="bm-sel-busy" class="font-mono text-base font-black text-[#B45309] block leading-none">2</span>
                        <span class="text-[9.5px] font-extrabold uppercase text-[#B45309] mt-1 block">Ocupados</span>
                    </div>
                    <div class="p-2.5 rounded-xl border border-[#FECDD3] bg-[#FFF1F2] text-center">
                        <span id="bm-sel-down" class="font-mono text-base font-black text-[#BE123C] block leading-none">0</span>
                        <span class="text-[9.5px] font-extrabold uppercase text-[#BE123C] mt-1 block">En revisión</span>
                    </div>
                    <div class="p-2.5 rounded-xl border border-[#DCEAE5] bg-[#F8FBFA] text-center">
                        <span id="bm-sel-cap" class="font-mono text-base font-black text-[#0C3B32] block leading-none">20</span>
                        <span class="text-[9.5px] font-extrabold uppercase text-[#526E68] mt-1 block">Total equipos</span>
                    </div>
                </div>

                {{-- Sesión Actual y Docente --}}
                <div class="md:col-span-3 p-3 rounded-xl border border-[#DCEAE5] bg-[#F8FBFA] space-y-1">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-[10px] font-extrabold uppercase tracking-wider text-[#0D4A3E]">Sesión Actual</span>
                        <span id="bm-sel-grupo" class="font-mono text-[10.5px] font-extrabold text-[#B45309]">SGLTI-RED-401</span>
                    </div>
                    <p id="bm-sel-materia" class="font-extrabold text-[#0C3B32] truncate">Conmutación y Enrutamiento</p>
                    <p id="bm-sel-docente" class="text-[11px] font-semibold text-[#526E68] truncate">Docente: Coordinación de Sistemas</p>
                </div>

                {{-- Equipamiento y Software Principal --}}
                <div class="md:col-span-4 p-3 rounded-xl border border-[#DCEAE5] bg-[#F8FBFA] space-y-1.5">
                    <span class="text-[10px] font-extrabold uppercase tracking-wider text-[#0D4A3E] block">Equipamiento y Software Instalado</span>
                    <p id="bm-sel-hardware" class="text-[11px] font-semibold text-[#0C3B32] line-clamp-2"></p>
                    <div id="bm-sel-software" class="flex flex-wrap gap-1 pt-0.5"></div>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- Geometría Compartida / Instanciada para Nivel 3 (se clona solo en el salón activo: 20 sillas + 20 PCs = 60 FPS fluidos) --}}
<template id="bm-3d-shared-room-tpl">
    <div class="bm-3d-whiteboard" aria-hidden="true">
        <div class="bm-3d-whiteboard-grid"></div>
    </div>
    <button type="button" class="bm-3d-projector">
        <span class="bm-3d-projector-led"></span>
        <span class="bm-3d-projector-tag">CAÑÓN</span>
    </button>
    <div class="bm-3d-desks-plane grid grid-cols-5 gap-x-1.5 gap-y-1.5 pt-8" data-instanced-row="top"></div>
    <div class="h-3.5 my-0.5 flex items-center justify-center opacity-45 pointer-events-none">
        <span class="w-full border-t border-dashed border-[#94A3B8]"></span>
    </div>
    <div class="bm-3d-desks-plane grid grid-cols-5 gap-x-1.5 gap-y-1.5 pb-1" data-instanced-row="bottom"></div>
    <div class="pt-1 border-t border-[#8A9399]/40 flex items-center justify-between text-[9.5px] font-mono" data-instanced-footer></div>
</template>

<template id="bm-3d-shared-workstation-tpl">
    <div class="bm-3d-desk-unit cursor-pointer">
        <div class="bm-3d-workstation-main">
            <span class="bm-3d-monitor"></span>
            <span class="bm-3d-keyboard"></span>
        </div>
        <span class="bm-3d-tower"></span>
        <span class="bm-3d-chair" aria-hidden="true"></span>
    </div>
</template>

{{-- Motor de Cámara 3D Aislado + Renderizador WebGL Sólido del Campus Universitario --}}
<script>
    (function () {
        if (window.LabTI3D && typeof window.LabTI3D.destroy === 'function') {
            window.LabTI3D.destroy();
        }
        // Aislar estrictamente el motor 3D: NUNCA inicializar en ningún Dashboard privado ni fuera de la vista del Mapa 3D
        if (document.querySelector('meta[name="shell-type"][content="private_dashboard"]')) {
            return;
        }
        const viewport = document.getElementById('bm-3d-viewport');
        const exteriorContainer = document.getElementById('bm-3d-exterior-container');
        const extCanvas = document.getElementById('bm-ext-webgl-canvas');
        if (!viewport || !extCanvas) return;

        const lifecycleCtrl = new AbortController();
        const sig = lifecycleCtrl.signal;
        let isDestroyed = false;

        const cursorTooltip = document.getElementById('bm-ext-cursor-tooltip');
        const hoverCard = document.getElementById('bm-3d-lab-hover-card');
        const selectedLabPanel = document.getElementById('bm-3d-selected-lab-panel');
        const floatingBackLevel2Btn = document.getElementById('btn-floating-back-level2');
        const extBtn = document.getElementById('btn-3d-exterior');
        const sceneContainer = document.getElementById('bm-3d-scene-container');
        const pbEl = document.getElementById('bm-3d-floor-pb');
        const paEl = document.getElementById('bm-3d-floor-pa');
        const roomTpl = document.getElementById('bm-3d-shared-room-tpl');
        const workstationTpl = document.getElementById('bm-3d-shared-workstation-tpl');

        const LOCAL_3D_LABS = @json(array_values($labs3d ?? []));
        if (!window.BM_DATA) window.BM_DATA = {};
        if (!Array.isArray(window.BM_DATA.labs) || !window.BM_DATA.labs.length) {
            window.BM_DATA.labs = LOCAL_3D_LABS;
        }
        function getLabsData() {
            return (window.BM_DATA && Array.isArray(window.BM_DATA.labs) && window.BM_DATA.labs.length)
                ? window.BM_DATA.labs
                : LOCAL_3D_LABS;
        }

        // Geometría prototipo única compartida en memoria para instanciar las 20 PCs y 20 sillas sin recalcular DOM pesado
        const sharedWorkstationProto = workstationTpl && workstationTpl.content ? workstationTpl.content.firstElementChild : null;
        window.LabTI3DSharedGeometry = {
            instancesPerRoom: 20,
            deskDimensions: [25, 19, 9],
            chairDimensions: [12, 5.5, 4],
            monitorDimensions: [15.5, 10.5, 2]
        };

        let isExteriorMode = true;
        let activeInteriorLabId = null;
        let hoveredLabId = null;
        let cur = { rotX: 54, rotZ: -18, scale: 0.95, panX: 0 };
        let tgt = { rotX: 54, rotZ: -18, scale: 0.95, panX: 0 };
        const orbitControls = {
            enableDamping: true,
            dampingFactor: 0.08,
            rotateSpeed: 1.65,
            touchRotateMultiplier: 1.35,
            zoomSpeed: 1.45,
            minPolarDeg: 8,
            maxPolarDeg: 82,
            minAzimuthDeg: -Infinity,
            maxAzimuthDeg: Infinity,
            minScale: 0.55,
            maxScale: 2.1
        };
        let animId = null;
        let moveRafId = null;
        let pendingPointerEvt = null;

        let dragging = false;
        let dragMoved = false;
        let dragDist = 0;
        let downTime = 0;
        let downTarget = null;
        let downTargetTime = 0;
        let lastHandledClickAt = 0;
        let startX = 0;
        let startY = 0;
        const activePointers = new Map();
        let pinchStartDist = 0;
        let pinchStartScale = 0.95;

        // =====================================================================
        // MOTOR WEBGL 3D SÓLIDO (NIVEL 1: EDIFICIO PRINCIPAL Y CAMPUS)
        // =====================================================================
        let gl = null;
        let glProgram = null;
        let glVbo = null;
        let glVertexCount = 0;
        let glLoc = {};
        let hoverBuilding = false;
        let hoverAnim = 0;
        let currentVpInv = null;
        let currentCamPos = [0, 25, 45];

        const BUILDING_AABB = {
            minX: -18.6, maxX: 18.6,
            minY: 0.2,   maxY: 8.6,
            minZ: -9.8,  maxZ: 2.8
        };

        function hexToRgb(hex) {
            const n = typeof hex === 'string' ? parseInt(hex.replace('#', ''), 16) : hex;
            return [((n >> 16) & 255) / 255, ((n >> 8) & 255) / 255, (n & 255) / 255];
        }

        function initExteriorWebGL() {
            if (!extCanvas) return;
            gl = extCanvas.getContext('webgl', { antialias: true, alpha: false, depth: true }) ||
                 extCanvas.getContext('experimental-webgl', { antialias: true, alpha: false, depth: true });
            if (!gl) return;

            const vsSource = `
                attribute vec3 aPos;
                attribute vec3 aNorm;
                attribute vec3 aCol;
                attribute float aIsBldg;
                uniform mat4 uVP;
                varying vec3 vNorm;
                varying vec3 vCol;
                varying vec3 vWorldPos;
                varying float vIsBldg;
                void main() {
                    gl_Position = uVP * vec4(aPos, 1.0);
                    vNorm = aNorm;
                    vCol = aCol;
                    vWorldPos = aPos;
                    vIsBldg = aIsBldg;
                }
            `;

            const fsSource = `
                precision mediump float;
                varying vec3 vNorm;
                varying vec3 vCol;
                varying vec3 vWorldPos;
                varying float vIsBldg;
                uniform float uHover;
                uniform vec3 uCamPos;
                uniform vec3 uFogColor;
                void main() {
                    vec3 N = normalize(vNorm);
                    if (!gl_FrontFacing) {
                        N = -N;
                    }
                    vec3 L1 = normalize(vec3(0.52, 0.88, 0.62));
                    vec3 L2 = normalize(vec3(-0.45, 0.55, -0.40));
                    float diff1 = max(dot(N, L1), 0.0);
                    float diff2 = max(dot(N, L2), 0.0) * 0.25;
                    float hemi = 0.52 + 0.48 * clamp(N.y, -1.0, 1.0);
                    float ao = smoothstep(-0.2, 1.6, vWorldPos.y) * 0.14 + 0.86;

                    vec3 baseCol = vCol;
                    if (vIsBldg > 0.5 && uHover > 0.01) {
                        baseCol = mix(baseCol, baseCol * vec3(1.06, 1.10, 1.07) + vec3(0.02, 0.05, 0.03), uHover);
                    }

                    vec3 lit = baseCol * (0.48 * hemi + 0.52 * diff1 + diff2) * ao;
                    float dist = length(vWorldPos - uCamPos);
                    float fogFactor = clamp((dist - 75.0) / 115.0, 0.0, 0.62);
                    vec3 finalCol = mix(lit, uFogColor, fogFactor);

                    gl_FragColor = vec4(finalCol, 1.0);
                }
            `;

            function compileShader(type, src) {
                const s = gl.createShader(type);
                gl.shaderSource(s, src);
                gl.compileShader(s);
                return s;
            }

            const vs = compileShader(gl.VERTEX_SHADER, vsSource);
            const fs = compileShader(gl.FRAGMENT_SHADER, fsSource);
            glProgram = gl.createProgram();
            gl.attachShader(glProgram, vs);
            gl.attachShader(glProgram, fs);
            gl.linkProgram(glProgram);
            gl.useProgram(glProgram);

            glLoc.aPos = gl.getAttribLocation(glProgram, 'aPos');
            glLoc.aNorm = gl.getAttribLocation(glProgram, 'aNorm');
            glLoc.aCol = gl.getAttribLocation(glProgram, 'aCol');
            glLoc.aIsBldg = gl.getAttribLocation(glProgram, 'aIsBldg');
            glLoc.uVP = gl.getUniformLocation(glProgram, 'uVP');
            glLoc.uHover = gl.getUniformLocation(glProgram, 'uHover');
            glLoc.uCamPos = gl.getUniformLocation(glProgram, 'uCamPos');
            glLoc.uFogColor = gl.getUniformLocation(glProgram, 'uFogColor');

            const verts = [];

            function pushTri(p1, p2, p3, nx, ny, nz, rgb, isBldg) {
                verts.push(
                    p1[0], p1[1], p1[2], nx, ny, nz, rgb[0], rgb[1], rgb[2], isBldg,
                    p2[0], p2[1], p2[2], nx, ny, nz, rgb[0], rgb[1], rgb[2], isBldg,
                    p3[0], p3[1], p3[2], nx, ny, nz, rgb[0], rgb[1], rgb[2], isBldg
                );
            }

            function pushQuad(p1, p2, p3, p4, nx, ny, nz, rgb, isBldg) {
                pushTri(p1, p2, p3, nx, ny, nz, rgb, isBldg);
                pushTri(p1, p3, p4, nx, ny, nz, rgb, isBldg);
            }

            function addBox(cx, cy, cz, sx, sy, sz, hexCol, isBldg = 0) {
                const rgb = hexToRgb(hexCol);
                const hx = sx * 0.5, hy = sy * 0.5, hz = sz * 0.5;
                const x0 = cx - hx, x1 = cx + hx;
                const y0 = cy - hy, y1 = cy + hy;
                const z0 = cz - hz, z1 = cz + hz;

                pushQuad([x0, y0, z1], [x1, y0, z1], [x1, y1, z1], [x0, y1, z1], 0, 0, 1, rgb, isBldg);
                pushQuad([x1, y0, z0], [x0, y0, z0], [x0, y1, z0], [x1, y1, z0], 0, 0, -1, rgb, isBldg);
                pushQuad([x0, y1, z1], [x1, y1, z1], [x1, y1, z0], [x0, y1, z0], 0, 1, 0, rgb, isBldg);
                pushQuad([x0, y0, z0], [x1, y0, z0], [x1, y0, z1], [x0, y0, z1], 0, -1, 0, rgb, isBldg);
                pushQuad([x1, y0, z1], [x1, y0, z0], [x1, y1, z0], [x1, y1, z1], 1, 0, 0, rgb, isBldg);
                pushQuad([x0, y0, z0], [x0, y0, z1], [x0, y1, z1], [x0, y1, z0], -1, 0, 0, rgb, isBldg);
            }

            function addCylinder(cx, cy, cz, radius, height, segs, hexCol, axis = 'y', isBldg = 0) {
                const rgb = hexToRgb(hexCol);
                const h2 = height * 0.5;
                for (let i = 0; i < segs; i++) {
                    const a0 = (i / segs) * Math.PI * 2;
                    const a1 = ((i + 1) / segs) * Math.PI * 2;
                    const c0 = Math.cos(a0), s0 = Math.sin(a0);
                    const c1 = Math.cos(a1), s1 = Math.sin(a1);
                    const cm = Math.cos((a0 + a1) * 0.5), sm = Math.sin((a0 + a1) * 0.5);

                    if (axis === 'y') {
                        const p0b = [cx + c0 * radius, cy - h2, cz + s0 * radius];
                        const p1b = [cx + c1 * radius, cy - h2, cz + s1 * radius];
                        const p1t = [cx + c1 * radius, cy + h2, cz + s1 * radius];
                        const p0t = [cx + c0 * radius, cy + h2, cz + s0 * radius];
                        pushQuad(p0b, p1b, p1t, p0t, cm, 0, sm, rgb, isBldg);
                        pushTri([cx, cy + h2, cz], p1t, p0t, 0, 1, 0, rgb, isBldg);
                        pushTri([cx, cy - h2, cz], p0b, p1b, 0, -1, 0, rgb, isBldg);
                    } else if (axis === 'x') {
                        const p0b = [cx - h2, cy + c0 * radius, cz + s0 * radius];
                        const p1b = [cx - h2, cy + c1 * radius, cz + s1 * radius];
                        const p1t = [cx + h2, cy + c1 * radius, cz + s1 * radius];
                        const p0t = [cx + h2, cy + c0 * radius, cz + s0 * radius];
                        pushQuad(p0b, p1b, p1t, p0t, 0, cm, sm, rgb, isBldg);
                        pushTri([cx + h2, cy, cz], p1t, p0t, 1, 0, 0, rgb, isBldg);
                        pushTri([cx - h2, cy, cz], p0b, p1b, -1, 0, 0, rgb, isBldg);
                    }
                }
            }

            // 1. Terreno del campus
            addBox(0, -0.35, 0, 220, 0.7, 220, '#74A96B', 0);
            for (let gx = -90; gx <= 90; gx += 18) {
                addBox(gx, -0.01, 0, 8.5, 0.04, 180, '#6B9F62', 0);
            }
            addBox(0, 0.04, -3.5, 88, 0.08, 5.5, '#DCD8CF', 0);
            addBox(-23.5, 0.04, 6.0, 4.2, 0.08, 34, '#DCD8CF', 0);
            addBox(23.5, 0.04, 6.0, 4.2, 0.08, 34, '#DCD8CF', 0);
            addBox(0, 0.04, -15.5, 52, 0.08, 3.8, '#DCD8CF', 0);

            // 2. Banqueta perimetral terracota
            addBox(0, 0.12, -3.5, 42.4, 0.24, 17.6, '#D8D4CC', 1);
            addBox(0, 0.16, -3.5, 41.6, 0.28, 16.8, '#C86446', 1);
            for (let tx = -18; tx <= 18; tx += 4.5) {
                addBox(tx, 0.305, 3.6, 0.12, 0.02, 2.4, '#A84B31', 1);
                addBox(tx, 0.305, -10.6, 0.12, 0.02, 2.4, '#A84B31', 1);
            }

            // 3. Edificio Principal de 2 niveles
            const bZ = -3.5;
            const bW = 36.0;
            const bD = 12.0;
            const bH = 6.8;

            addBox(0, 0.30 + bH * 0.5, bZ, bW, bH, bD, '#EAE5DC', 1);
            addBox(0, 0.48, bZ, bW + 0.16, 0.36, bD + 0.16, '#C8C3B8', 1);
            addBox(0, 3.70, bZ, bW + 0.18, 0.18, bD + 0.18, '#D8D3C8', 1);

            addBox(0, 1.18, bZ, bW + 0.22, 0.82, bD + 0.22, '#1E8449', 1);
            addBox(0, 0.74, bZ, bW + 0.24, 0.10, bD + 0.24, '#145A32', 1);

            addBox(0, 4.48, bZ, bW + 0.22, 0.82, bD + 0.22, '#1E8449', 1);
            addBox(0, 4.04, bZ, bW + 0.24, 0.10, bD + 0.24, '#145A32', 1);

            const winFloorsY = [2.52, 5.82];
            for (let f = 0; f < winFloorsY.length; f++) {
                const wy = winFloorsY[f];
                for (let w = 0; w < 8; w++) {
                    const wx = -14.7 + w * 4.2;
                    addBox(wx, wy, bZ + bD * 0.5 + 0.08, 3.10, 1.55, 0.14, '#3E4C59', 1);
                    addBox(wx, wy, bZ + bD * 0.5 + 0.12, 2.86, 1.32, 0.12, '#15222E', 1);
                    addBox(wx, wy, bZ + bD * 0.5 + 0.16, 0.10, 1.36, 0.10, '#3E4C59', 1);
                    addBox(wx - 0.65, wy + 0.1, bZ + bD * 0.5 + 0.16, 0.35, 0.95, 0.08, '#283E52', 1);

                    addBox(wx, wy, bZ - bD * 0.5 - 0.08, 3.10, 1.55, 0.14, '#3E4C59', 1);
                    addBox(wx, wy, bZ - bD * 0.5 - 0.12, 2.86, 1.32, 0.12, '#15222E', 1);
                    addBox(wx, wy, bZ - bD * 0.5 - 0.16, 0.10, 1.36, 0.10, '#3E4C59', 1);
                }

                for (let sw = -1; sw <= 1; sw++) {
                    const wz = bZ + sw * 3.4;
                    addBox(-bW * 0.5 - 0.08, wy, wz, 0.14, 1.50, 2.40, '#3E4C59', 1);
                    addBox(-bW * 0.5 - 0.12, wy, wz, 0.12, 1.28, 2.16, '#15222E', 1);
                    addBox(bW * 0.5 + 0.08, wy, wz, 0.14, 1.50, 2.40, '#3E4C59', 1);
                    addBox(bW * 0.5 + 0.12, wy, wz, 0.12, 1.28, 2.16, '#15222E', 1);
                }
            }

            for (let c = 0; c < 9; c++) {
                const colX = -16.8 + c * 4.2;
                addCylinder(colX, 0.30 + bH * 0.5, bZ + bD * 0.5 + 0.34, 0.22, bH, 12, '#F2EFE9', 'y', 1);
                addBox(colX, 0.45, bZ + bD * 0.5 + 0.34, 0.62, 0.30, 0.62, '#D5D0C5', 1);
                addCylinder(colX, 0.30 + bH * 0.5, bZ - bD * 0.5 - 0.34, 0.22, bH, 12, '#E8E4DC', 'y', 1);
            }

            // 4. Techo plano terracota con pretil y caseta
            const roofY = 0.30 + bH;
            addBox(0, roofY + 0.12, bZ, bW - 0.4, 0.28, bD - 0.4, '#B85236', 1);
            for (let rx = -14; rx <= 14; rx += 4.0) {
                addBox(rx, roofY + 0.27, bZ, 0.12, 0.02, bD - 1.2, '#9E4229', 1);
            }

            const pH = 0.62;
            const pT = 0.55;
            addBox(0, roofY + pH * 0.5, bZ + bD * 0.5 - pT * 0.4, bW + 0.36, pH, pT, '#E5E1D8', 1);
            addBox(0, roofY + pH * 0.5, bZ - bD * 0.5 + pT * 0.4, bW + 0.36, pH, pT, '#E5E1D8', 1);
            addBox(-bW * 0.5 + pT * 0.4, roofY + pH * 0.5, bZ, pT, pH, bD + 0.36, '#E5E1D8', 1);
            addBox(bW * 0.5 - pT * 0.4, roofY + pH * 0.5, bZ, pT, pH, bD + 0.36, '#E5E1D8', 1);

            const casH = 1.75;
            addBox(0, roofY + 0.24 + casH * 0.5, bZ, 7.6, casH, 4.8, '#E6E2DA', 1);
            addBox(0, roofY + 0.24 + casH + 0.10, bZ, 8.1, 0.22, 5.3, '#F4F1EA', 1);
            addBox(-1.8, roofY + 1.15, bZ + 2.42, 1.8, 0.85, 0.08, '#2C3A47', 1);
            addBox(1.8, roofY + 1.00, bZ + 2.42, 1.1, 1.35, 0.08, '#3E4C59', 1);

            // 5. Estacionamiento frontal y autos 3D
            const parkZ = 12.2;
            const parkW = 41.6;
            const parkD = 14.2;
            addBox(0, 0.06, parkZ, parkW, 0.12, parkD, '#2B3036', 0);
            addBox(0, 0.12, parkZ + parkD * 0.5, parkW + 0.4, 0.22, 0.45, '#D8D4CC', 0);
            addBox(-parkW * 0.5, 0.12, parkZ, 0.45, 0.22, parkD, '#D8D4CC', 0);
            addBox(parkW * 0.5, 0.12, parkZ, 0.45, 0.22, parkD, '#D8D4CC', 0);

            function addLowPolyCar(cx, cz, bodyColor, roofColor) {
                const cy = 0.12;
                addBox(cx, cy + 0.02, cz, 2.35, 0.04, 4.5, '#171A1E', 0);
                addBox(cx, cy + 0.48, cz, 2.15, 0.58, 4.35, bodyColor, 0);
                addBox(cx, cy + 0.30, cz - 2.18, 2.05, 0.24, 0.15, '#1F2937', 0);
                addBox(cx, cy + 0.30, cz + 2.18, 2.05, 0.24, 0.15, '#1F2937', 0);
                addBox(cx, cy + 0.96, cz + 0.15, 1.82, 0.52, 2.25, roofColor || bodyColor, 0);
                addBox(cx, cy + 0.94, cz - 0.99, 1.62, 0.40, 0.08, '#141E28', 0);
                addBox(cx, cy + 0.94, cz + 1.29, 1.62, 0.40, 0.08, '#141E28', 0);
                addBox(cx, cy + 0.94, cz + 0.15, 1.86, 0.36, 1.85, '#141E28', 0);
                addBox(cx - 0.72, cy + 0.52, cz - 2.19, 0.38, 0.18, 0.06, '#FEF08A', 0);
                addBox(cx + 0.72, cy + 0.52, cz - 2.19, 0.38, 0.18, 0.06, '#FEF08A', 0);
                addBox(cx - 0.72, cy + 0.52, cz + 2.19, 0.42, 0.18, 0.06, '#EF4444', 0);
                addBox(cx + 0.72, cy + 0.52, cz + 2.19, 0.42, 0.18, 0.06, '#EF4444', 0);
                const wheelPositions = [
                    [cx - 1.08, cy + 0.34, cz - 1.35],
                    [cx + 1.08, cy + 0.34, cz - 1.35],
                    [cx - 1.08, cy + 0.34, cz + 1.35],
                    [cx + 1.08, cy + 0.34, cz + 1.35],
                ];
                wheelPositions.forEach(wp => {
                    addCylinder(wp[0], wp[1], wp[2], 0.34, 0.28, 10, '#141619', 'x', 0);
                    addCylinder(wp[0] + (wp[0] < cx ? -0.03 : 0.03), wp[1], wp[2], 0.19, 0.29, 8, '#CBD5E1', 'x', 0);
                });
            }

            const numBays = 10;
            const bayWidth = 3.8;
            const startBayX = -numBays * bayWidth * 0.5;
            const carsByBay = {
                1: { body: '#F8FAFC', roof: '#E2E8F0' },
                2: { body: '#2563EB', roof: '#1D4ED8' },
                4: { body: '#334155', roof: '#1E293B' },
                6: { body: '#DC2626', roof: '#B91C1C' },
                7: { body: '#CBD5E1', roof: '#94A3B8' },
                9: { body: '#0F766E', roof: '#115E59' },
            };

            for (let b = 0; b <= numBays; b++) {
                const lx = startBayX + b * bayWidth;
                addBox(lx, 0.13, 8.6, 0.12, 0.02, 6.2, '#F3F4F6', 0);
                if (b < numBays) {
                    const bayCenterX = lx + bayWidth * 0.5;
                    addBox(bayCenterX, 0.20, 6.1, 2.2, 0.16, 0.32, '#F59E0B', 0);
                    if (carsByBay[b]) {
                        addLowPolyCar(bayCenterX, 8.9, carsByBay[b].body, carsByBay[b].roof);
                    }
                }
            }

            for (let dl = -15; dl <= 15; dl += 5) {
                addBox(dl, 0.13, 15.2, 2.4, 0.02, 0.14, '#E5E7EB', 0);
            }

            function addCampusLamp(lx, lz) {
                addBox(lx, 0.32, lz, 0.42, 0.35, 0.42, '#64748B', 0);
                addCylinder(lx, 2.4, lz, 0.10, 4.2, 8, '#334155', 'y', 0);
                addBox(lx, 4.45, lz + 0.4, 0.14, 0.12, 0.95, '#334155', 0);
                addBox(lx, 4.36, lz + 0.75, 0.36, 0.14, 0.48, '#FEF08A', 0);
            }

            [-17.5, -8.8, 0, 8.8, 17.5].forEach(lx => addCampusLamp(lx, 4.5));
            [-21.2, 21.2].forEach(lx => {
                addCampusLamp(lx, -2.0);
                addCampusLamp(lx, 10.0);
            });

            function addCampusBench(bx, bz, rot90 = false) {
                if (!rot90) {
                    addBox(bx - 0.8, 0.35, bz, 0.16, 0.45, 0.65, '#334155', 0);
                    addBox(bx + 0.8, 0.35, bz, 0.16, 0.45, 0.65, '#334155', 0);
                    addBox(bx, 0.58, bz, 2.2, 0.12, 0.68, '#A97142', 0);
                    addBox(bx, 0.92, bz - 0.28, 2.2, 0.52, 0.12, '#935F34', 0);
                } else {
                    addBox(bx, 0.35, bz - 0.8, 0.65, 0.45, 0.16, '#334155', 0);
                    addBox(bx, 0.35, bz + 0.8, 0.65, 0.45, 0.16, '#334155', 0);
                    addBox(bx, 0.58, bz, 0.68, 0.12, 2.2, '#A97142', 0);
                }
            }

            addCampusBench(-12, -13.6, false);
            addCampusBench(0, -13.6, false);
            addCampusBench(12, -13.6, false);
            addCampusBench(-25.2, 2.0, true);
            addCampusBench(25.2, 2.0, true);

            function addLowPolyTree(tx, tz, sc = 1.0) {
                addBox(tx, 0.03, tz, 2.6 * sc, 0.04, 2.6 * sc, '#52824B', 0);
                addCylinder(tx, 1.2 * sc, tz, 0.36 * sc, 2.4 * sc, 8, '#6E4B32', 'y', 0);
                addBox(tx, 2.8 * sc, tz, 3.1 * sc, 1.7 * sc, 3.1 * sc, '#3E7D3B', 0);
                addBox(tx, 4.1 * sc, tz, 2.35 * sc, 1.45 * sc, 2.35 * sc, '#4E944B', 0);
                addBox(tx, 5.15 * sc, tz, 1.45 * sc, 1.05 * sc, 1.45 * sc, '#65AD61', 0);
            }

            const treeLocations = [
                [-28, -12, 1.15], [-33, -4, 1.0], [-28, 5, 1.2], [-34, 14, 0.95], [-26, 19, 1.1],
                [28, -12, 1.1],  [33, -3, 1.2],  [28, 6, 0.95], [34, 15, 1.15], [26, 20, 1.0],
                [-20, -21, 1.25], [-10, -23, 1.05], [0, -22, 1.15], [10, -23, 1.0], [20, -21, 1.2],
                [-42, -20, 1.3], [-45, 2, 1.15], [42, -18, 1.25], [46, 4, 1.1],
                [-16, 23, 0.95], [16, 23, 1.05], [-38, 25, 1.2], [38, 25, 1.15]
            ];
            treeLocations.forEach(t => addLowPolyTree(t[0], t[1], t[2]));

            addBox(-46, 3.2, -36, 26, 6.4, 11, '#E2DDD4', 0);
            addBox(-46, 1.2, -30.4, 26.2, 0.75, 0.2, '#1E8449', 0);
            addBox(-46, 4.3, -30.4, 26.2, 0.75, 0.2, '#1E8449', 0);
            addBox(-46, 6.55, -36, 25.6, 0.35, 10.6, '#B85236', 0);

            addBox(46, 3.5, -34, 24, 7.0, 12, '#E5E0D7', 0);
            addBox(46, 1.3, -27.9, 24.2, 0.8, 0.2, '#1E8449', 0);
            addBox(46, 4.6, -27.9, 24.2, 0.8, 0.2, '#1E8449', 0);
            addBox(46, 7.15, -34, 23.6, 0.35, 11.6, '#B85236', 0);

            addBox(52, 0.08, 12, 22, 0.14, 14, '#CBD5E1', 0);
            addBox(52, 0.16, 12, 19, 0.06, 11, '#2E7D5B', 0);
            addBox(52, 0.20, 12, 0.15, 0.04, 11, '#F8FAFC', 0);
            addCylinder(42.8, 1.6, 12, 0.12, 3.2, 6, '#475569', 'y', 0);
            addBox(43.1, 3.0, 12, 0.12, 1.1, 1.6, '#F8FAFC', 0);
            addCylinder(61.2, 1.6, 12, 0.12, 3.2, 6, '#475569', 'y', 0);
            addBox(60.9, 3.0, 12, 0.12, 1.1, 1.6, '#F8FAFC', 0);

            const vertexArray = new Float32Array(verts);
            glVertexCount = vertexArray.length / 10;

            glVbo = gl.createBuffer();
            gl.bindBuffer(gl.ARRAY_BUFFER, glVbo);
            gl.bufferData(gl.ARRAY_BUFFER, vertexArray, gl.STATIC_DRAW);

            const stride = 10 * 4;
            gl.enableVertexAttribArray(glLoc.aPos);
            gl.vertexAttribPointer(glLoc.aPos, 3, gl.FLOAT, false, stride, 0);

            gl.enableVertexAttribArray(glLoc.aNorm);
            gl.vertexAttribPointer(glLoc.aNorm, 3, gl.FLOAT, false, stride, 3 * 4);

            gl.enableVertexAttribArray(glLoc.aCol);
            gl.vertexAttribPointer(glLoc.aCol, 3, gl.FLOAT, false, stride, 6 * 4);

            gl.enableVertexAttribArray(glLoc.aIsBldg);
            gl.vertexAttribPointer(glLoc.aIsBldg, 1, gl.FLOAT, false, stride, 9 * 4);

            gl.enable(gl.DEPTH_TEST);
            gl.depthFunc(gl.LEQUAL);
            gl.disable(gl.CULL_FACE);
        }

        function mat4Perspective(fovRad, aspect, near, far) {
            const f = 1.0 / Math.tan(fovRad * 0.5);
            const nf = 1.0 / (near - far);
            return [
                f / aspect, 0, 0, 0,
                0, f, 0, 0,
                0, 0, (far + near) * nf, -1,
                0, 0, (2 * far * near) * nf, 0
            ];
        }

        function mat4LookAt(eye, target, up) {
            let zx = eye[0] - target[0], zy = eye[1] - target[1], zz = eye[2] - target[2];
            let zlen = Math.hypot(zx, zy, zz) || 1;
            zx /= zlen; zy /= zlen; zz /= zlen;

            let xx = up[1] * zz - up[2] * zy;
            let xy = up[2] * zx - up[0] * zz;
            let xz = up[0] * zy - up[1] * zx;
            let xlen = Math.hypot(xx, xy, xz) || 1;
            xx /= xlen; xy /= xlen; xz /= xlen;

            let yx = zy * xz - zz * xy;
            let yy = zz * xx - zx * xz;
            let yz = zx * xy - zy * xx;

            return [
                xx, yx, zx, 0,
                xy, yy, zy, 0,
                xz, yz, zz, 0,
                -(xx * eye[0] + xy * eye[1] + xz * eye[2]),
                -(yx * eye[0] + yy * eye[1] + yz * eye[2]),
                -(zx * eye[0] + zy * eye[1] + zz * eye[2]),
                1
            ];
        }

        function mat4Multiply(a, b) {
            const out = new Array(16).fill(0);
            for (let i = 0; i < 4; i++) {
                for (let j = 0; j < 4; j++) {
                    out[j * 4 + i] =
                        a[0 * 4 + i] * b[j * 4 + 0] +
                        a[1 * 4 + i] * b[j * 4 + 1] +
                        a[2 * 4 + i] * b[j * 4 + 2] +
                        a[3 * 4 + i] * b[j * 4 + 3];
                }
            }
            return out;
        }

        function mat4Invert(m) {
            const inv = new Array(16);
            inv[0] = m[5]*m[10]*m[15] - m[5]*m[11]*m[14] - m[9]*m[6]*m[15] + m[9]*m[7]*m[14] + m[13]*m[6]*m[11] - m[13]*m[7]*m[10];
            inv[4] = -m[4]*m[10]*m[15] + m[4]*m[11]*m[14] + m[8]*m[6]*m[15] - m[8]*m[7]*m[14] - m[12]*m[6]*m[11] + m[12]*m[7]*m[10];
            inv[8] = m[4]*m[9]*m[15] - m[4]*m[11]*m[13] - m[8]*m[5]*m[15] + m[8]*m[7]*m[13] + m[12]*m[5]*m[11] - m[12]*m[7]*m[9];
            inv[12] = -m[4]*m[9]*m[14] + m[4]*m[10]*m[13] + m[8]*m[5]*m[14] - m[8]*m[6]*m[13] - m[12]*m[5]*m[10] + m[12]*m[6]*m[9];
            inv[1] = -m[1]*m[10]*m[15] + m[1]*m[11]*m[14] + m[9]*m[2]*m[15] - m[9]*m[3]*m[14] - m[13]*m[2]*m[11] + m[13]*m[3]*m[10];
            inv[5] = m[0]*m[10]*m[15] - m[0]*m[11]*m[14] - m[8]*m[2]*m[15] + m[8]*m[3]*m[14] + m[12]*m[2]*m[11] - m[12]*m[3]*m[10];
            inv[9] = -m[0]*m[9]*m[15] + m[0]*m[11]*m[13] + m[8]*m[1]*m[15] - m[8]*m[3]*m[13] - m[12]*m[1]*m[11] + m[12]*m[3]*m[9];
            inv[13] = m[0]*m[9]*m[14] - m[0]*m[10]*m[13] - m[8]*m[1]*m[14] + m[8]*m[2]*m[13] + m[12]*m[1]*m[10] - m[12]*m[2]*m[9];
            inv[2] = m[1]*m[6]*m[15] - m[1]*m[7]*m[14] - m[5]*m[2]*m[15] + m[5]*m[3]*m[14] + m[13]*m[2]*m[7] - m[13]*m[3]*m[6];
            inv[6] = -m[0]*m[6]*m[15] + m[0]*m[7]*m[14] + m[4]*m[2]*m[15] - m[4]*m[3]*m[14] - m[12]*m[2]*m[7] + m[12]*m[3]*m[6];
            inv[10] = m[0]*m[5]*m[15] - m[0]*m[7]*m[13] - m[4]*m[1]*m[15] + m[4]*m[3]*m[13] + m[12]*m[1]*m[7] - m[12]*m[3]*m[5];
            inv[14] = -m[0]*m[5]*m[14] + m[0]*m[6]*m[13] + m[4]*m[1]*m[14] - m[4]*m[2]*m[13] - m[12]*m[1]*m[6] + m[12]*m[2]*m[5];
            inv[3] = -m[1]*m[6]*m[11] + m[1]*m[7]*m[10] + m[5]*m[2]*m[11] - m[5]*m[3]*m[10] - m[9]*m[2]*m[7] + m[9]*m[3]*m[6];
            inv[7] = m[0]*m[6]*m[11] - m[0]*m[7]*m[10] - m[4]*m[2]*m[11] + m[4]*m[3]*m[10] + m[8]*m[2]*m[7] - m[8]*m[3]*m[6];
            inv[11] = -m[0]*m[5]*m[11] + m[0]*m[7]*m[9] + m[4]*m[1]*m[11] - m[4]*m[3]*m[9] - m[8]*m[1]*m[7] + m[8]*m[3]*m[5];
            inv[15] = m[0]*m[5]*m[10] - m[0]*m[6]*m[9] - m[4]*m[1]*m[10] + m[4]*m[2]*m[9] + m[8]*m[1]*m[6] - m[8]*m[2]*m[5];

            let det = m[0]*inv[0] + m[1]*inv[4] + m[2]*inv[8] + m[3]*inv[12];
            if (!det) return null;
            det = 1.0 / det;
            for (let i = 0; i < 16; i++) inv[i] *= det;
            return inv;
        }

        function unprojectPoint(ndcX, ndcY, ndcZ, vpInv) {
            const x = vpInv[0]*ndcX + vpInv[4]*ndcY + vpInv[8]*ndcZ + vpInv[12];
            const y = vpInv[1]*ndcX + vpInv[5]*ndcY + vpInv[9]*ndcZ + vpInv[13];
            const z = vpInv[2]*ndcX + vpInv[6]*ndcY + vpInv[10]*ndcZ + vpInv[14];
            const w = vpInv[3]*ndcX + vpInv[7]*ndcY + vpInv[11]*ndcZ + vpInv[15];
            return w !== 0 ? [x / w, y / w, z / w] : [x, y, z];
        }

        function raycastBuilding(clientX, clientY) {
            if (!extCanvas || !currentVpInv) return null;
            const rect = extCanvas.getBoundingClientRect();
            if (!rect.width || !rect.height) return null;

            const ndcX = ((clientX - rect.left) / rect.width) * 2 - 1;
            const ndcY = 1 - ((clientY - rect.top) / rect.height) * 2;

            const pNear = unprojectPoint(ndcX, ndcY, -1, currentVpInv);
            const pFar = unprojectPoint(ndcX, ndcY, 1, currentVpInv);

            const dir = [pFar[0] - pNear[0], pFar[1] - pNear[1], pFar[2] - pNear[2]];
            const len = Math.hypot(dir[0], dir[1], dir[2]) || 1;
            dir[0] /= len; dir[1] /= len; dir[2] /= len;

            let tmin = -Infinity, tmax = Infinity;
            const bounds = [
                [BUILDING_AABB.minX, BUILDING_AABB.maxX, pNear[0], dir[0]],
                [BUILDING_AABB.minY, BUILDING_AABB.maxY, pNear[1], dir[1]],
                [BUILDING_AABB.minZ, BUILDING_AABB.maxZ, pNear[2], dir[2]]
            ];

            for (let i = 0; i < 3; i++) {
                const bMin = bounds[i][0], bMax = bounds[i][1], orig = bounds[i][2], d = bounds[i][3];
                if (Math.abs(d) < 1e-6) {
                    if (orig < bMin || orig > bMax) return null;
                } else {
                    let t1 = (bMin - orig) / d;
                    let t2 = (bMax - orig) / d;
                    if (t1 > t2) { const tmp = t1; t1 = t2; t2 = tmp; }
                    if (t1 > tmin) tmin = t1;
                    if (t2 < tmax) tmax = t2;
                    if (tmin > tmax) return null;
                }
            }

            if (tmax < 0) return null;
            const tHit = tmin >= 0 ? tmin : tmax;
            return {
                y: pNear[1] + dir[1] * tHit,
                floor: 'pb'
            };
        }

        function renderExteriorWebGL() {
            if (isDestroyed || !gl || !extCanvas || !isExteriorMode) return;
            const dpr = Math.min(window.devicePixelRatio || 1, 2);
            const w = extCanvas.clientWidth || 960;
            const h = extCanvas.clientHeight || 550;
            if (extCanvas.width !== Math.floor(w * dpr) || extCanvas.height !== Math.floor(h * dpr)) {
                extCanvas.width = Math.floor(w * dpr);
                extCanvas.height = Math.floor(h * dpr);
            }

            gl.viewport(0, 0, extCanvas.width, extCanvas.height);
            const isDarkTheme = document.documentElement.getAttribute('data-theme') === 'dark';
            const skyCol = isDarkTheme ? [0.06, 0.13, 0.17] : [0.81, 0.91, 0.97];
            gl.clearColor(skyCol[0], skyCol[1], skyCol[2], 1.0);
            gl.clear(gl.COLOR_BUFFER_BIT | gl.DEPTH_BUFFER_BIT);

            const elevDeg = Math.max(orbitControls.minPolarDeg, Math.min(orbitControls.maxPolarDeg, 90 - cur.rotX));
            const elevRad = (elevDeg * Math.PI) / 180;
            const azimRad = (-cur.rotZ * Math.PI) / 180;
            const dist = Math.max(20, Math.min(82, 45 / Math.max(orbitControls.minScale, cur.scale)));

            const target = [-cur.panX * 0.05, 3.0, -1.0];
            const camX = target[0] + dist * Math.cos(elevRad) * Math.sin(azimRad);
            const camY = Math.max(2.2, target[1] + dist * Math.sin(elevRad));
            const camZ = target[2] + dist * Math.cos(elevRad) * Math.cos(azimRad);
            currentCamPos = [camX, camY, camZ];

            const proj = mat4Perspective((38 * Math.PI) / 180, w / Math.max(1, h), 1.0, 260.0);
            const view = mat4LookAt(currentCamPos, target, [0, 1, 0]);
            const vp = mat4Multiply(proj, view);
            currentVpInv = mat4Invert(vp);

            const targetHover = hoverBuilding ? 1.0 : 0.0;
            hoverAnim += (targetHover - hoverAnim) * 0.25;

            gl.useProgram(glProgram);
            gl.uniformMatrix4fv(glLoc.uVP, false, new Float32Array(vp));
            gl.uniform1f(glLoc.uHover, hoverAnim);
            gl.uniform3fv(glLoc.uCamPos, new Float32Array(currentCamPos));
            if (glLoc.uFogColor) {
                gl.uniform3fv(glLoc.uFogColor, new Float32Array(isDarkTheme ? [0.07, 0.15, 0.19] : [0.85, 0.93, 0.97]));
            }

            gl.bindBuffer(gl.ARRAY_BUFFER, glVbo);
            gl.drawArrays(gl.TRIANGLES, 0, glVertexCount);
        }

        function getAutoFit() {
            const vw = (viewport && viewport.clientWidth) ? viewport.clientWidth : 920;
            return Math.min(1.0, Math.max(0.54, (vw - 64) / 1120));
        }

        function renderRig() {
            if (isDestroyed) return;
            if (isExteriorMode) {
                renderExteriorWebGL();
            }
            const fit = getAutoFit();
            const effScale = cur.scale * fit;
            const effPanX = cur.panX * fit;
            const t = `translate3d(${effPanX.toFixed(1)}px, 0px, 0px) rotateX(${cur.rotX.toFixed(2)}deg) rotateZ(${cur.rotZ.toFixed(2)}deg) scale(${effScale.toFixed(3)})`;
            if (pbEl && !pbEl.classList.contains('hidden')) pbEl.style.transform = t;
            if (paEl && !paEl.classList.contains('hidden')) paEl.style.transform = t;
        }

        function tick() {
            if (isDestroyed) {
                animId = null;
                return;
            }
            const dx = tgt.rotX - cur.rotX;
            const dz = tgt.rotZ - cur.rotZ;
            const ds = tgt.scale - cur.scale;
            const dp = tgt.panX - cur.panX;
            const dh = (hoverBuilding ? 1.0 : 0.0) - hoverAnim;

            if (!orbitControls.enableDamping || (Math.abs(dx) < 0.03 && Math.abs(dz) < 0.03 && Math.abs(ds) < 0.001 && Math.abs(dp) < 0.15 && Math.abs(dh) < 0.01)) {
                cur.rotX = tgt.rotX;
                cur.rotZ = tgt.rotZ;
                cur.scale = tgt.scale;
                cur.panX = tgt.panX;
                hoverAnim = hoverBuilding ? 1.0 : 0.0;
                renderRig();
                animId = null;
                return;
            }

            const damp = orbitControls.dampingFactor;
            cur.rotX += dx * damp;
            cur.rotZ += dz * damp;
            cur.scale += ds * (damp * 1.35);
            cur.panX += dp * (damp * 1.25);
            renderRig();
            animId = requestAnimationFrame(tick);
        }

        function startLerp() {
            if (isDestroyed) return;
            if (!animId) animId = requestAnimationFrame(tick);
        }

        // =====================================================================
        // TARJETA FLOTANTE COMPLETA EN HOVER (NIVEL 2 · SIN CORTARSE ABAJO)
        // =====================================================================
        const escHtml = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

        function populateLabHoverCard(labId) {
            if (!hoverCard) return false;
            const labsData = getLabsData();
            const lab = labsData.find(l => String(l.id) === String(labId) || String(l.codigo) === String(labId));
            if (!lab) return false;

            const totalCap = (lab.pcs && lab.pcs.length) || 20;
            const freeCnt = lab.conteo ? lab.conteo.disponible : (lab.libres ?? 0);
            const busyCnt = lab.conteo ? lab.conteo.ocupado : (lab.ocupadas ?? 0);
            const downCnt = lab.conteo ? lab.conteo.mantenimiento : (lab.mantenimiento ?? 0);

            document.getElementById('bm-hov-code').textContent = `${lab.etiqueta || ('LAB ' + lab.id)} · ${lab.codigo}`;
            document.getElementById('bm-hov-floor').textContent = lab.planta || 'Planta Baja';
            document.getElementById('bm-hov-name').textContent = lab.nombre || lab.corto || ('Laboratorio ' + lab.codigo);

            const canonEl = document.getElementById('bm-hov-canon');
            if (canonEl) {
                canonEl.textContent = lab.canon ? (lab.canon_estado || 'Cañón 4K Activo') : 'Sin Cañón';
                canonEl.className = 'px-2 py-0.5 rounded-md text-[10.5px] font-extrabold border ' +
                    (lab.canon
                        ? 'bg-[#ECFDF5] text-[#047857] border-[#A7F3D0]'
                        : 'bg-[#FFF1F2] text-[#BE123C] border-[#FECDD3]');
            }

            const sesBadge = document.getElementById('bm-hov-session-badge');
            if (sesBadge) {
                sesBadge.textContent = lab.en_sesion_docente ? (lab.badge || 'En Clase / Sesión Activa') : 'Práctica Libre Abierta';
                sesBadge.className = 'text-[9.5px] font-extrabold uppercase tracking-wider ' +
                    (lab.en_sesion_docente ? 'text-[#B45309]' : 'text-[#047857]');
            }
            document.getElementById('bm-hov-grupo').textContent = lab.grupo || 'Abierto';
            document.getElementById('bm-hov-materia').textContent = lab.asignatura || 'Práctica Abierta de Ingeniería';
            document.getElementById('bm-hov-docente').textContent = 'Docente: ' + (lab.docente || 'Coordinación de Sistemas');

            document.getElementById('bm-hov-cap').textContent = totalCap;
            document.getElementById('bm-hov-free').textContent = freeCnt;
            document.getElementById('bm-hov-busy').textContent = busyCnt;
            document.getElementById('bm-hov-down').textContent = downCnt;

            const hrsEl = document.getElementById('bm-hov-hours');
            if (hrsEl) {
                hrsEl.textContent = `${lab.horas_libres ?? 6}h libres · ${lab.horas_ocupadas ?? 6}h ocup.`;
            }

            const swWrap = document.getElementById('bm-hov-software');
            if (swWrap) {
                const swArr = Array.isArray(lab.software) ? lab.software.slice(0, 5) : [];
                swWrap.innerHTML = swArr.map(s =>
                    `<span class="px-2 py-0.5 rounded-md bg-[#F8FBFA] border border-[#DCEAE5] text-[10px] font-bold text-[#0C3B32]">${escHtml(s)}</span>`
                ).join('');
            }
            return true;
        }

        function positionLabHoverCard(clientX, clientY) {
            if (!hoverCard || !viewport) return;
            const vpRect = viewport.getBoundingClientRect();
            const vpW = viewport.clientWidth || vpRect.width;
            const vpH = viewport.clientHeight || vpRect.height;
            const cardW = hoverCard.offsetWidth || 320;
            const cardH = hoverCard.offsetHeight || 268;
            const pad = 10;
            const offset = 16;

            // Coordenadas exactas del puntero dentro del contenedor 3D (#bm-3d-viewport)
            const relX = clientX - vpRect.left;
            const relY = clientY - vpRect.top;

            // Colocar junto al puntero; invertir a la izquierda si rebasa el borde derecho
            let left = relX + offset;
            if (left + cardW > vpW - pad) {
                left = relX - cardW - offset;
            }

            // Colocar a la altura del puntero; ajustar arriba automáticamente si se acerca al borde inferior
            let top = relY - 16;
            const maxVisibleBottom = Math.min(vpH - pad, window.innerHeight - vpRect.top - pad);
            if (top + cardH > maxVisibleBottom) {
                top = Math.min(relY - cardH - 12, maxVisibleBottom - cardH);
            }

            const minLeft = Math.max(pad, -vpRect.left + pad);
            const maxLeft = Math.max(minLeft, Math.min(vpW - cardW - pad, window.innerWidth - vpRect.left - cardW - pad));
            const minTop = Math.max(pad, -vpRect.top + pad);
            const maxTop = Math.max(minTop, maxVisibleBottom - cardH);

            left = Math.min(Math.max(minLeft, left), maxLeft);
            top = Math.min(Math.max(minTop, top), maxTop);

            hoverCard.style.left = `${Math.round(left)}px`;
            hoverCard.style.top = `${Math.round(top)}px`;
        }

        function hideLabHoverCard() {
            hoveredLabId = null;
            if (hoverCard) hoverCard.classList.remove('is-visible');
        }

        function hideSelectedLabPanel() {
            if (selectedLabPanel) {
                selectedLabPanel.classList.add('hidden');
            }
        }

        function populateSelectedLabPanel(lab) {
            if (!selectedLabPanel || !lab) return;
            const pcsArr = Array.isArray(lab.pcs) ? lab.pcs : [];
            const totalCap = pcsArr.length || 20;
            const freeCnt = pcsArr.length
                ? pcsArr.filter(p => p.estado === 'disponible' || p.estado === 'libre').length
                : (lab.conteo ? lab.conteo.disponible : (lab.libres ?? 0));
            const downCnt = pcsArr.length
                ? pcsArr.filter(p => p.estado === 'mantenimiento').length
                : (lab.conteo ? lab.conteo.mantenimiento : (lab.mantenimiento ?? 0));
            const busyCnt = pcsArr.length
                ? Math.max(0, totalCap - freeCnt - downCnt)
                : (lab.conteo ? lab.conteo.ocupado : (lab.ocupadas ?? 0));

            const setTxt = (id, val) => {
                const el = document.getElementById(id);
                if (el) el.textContent = val;
            };

            setTxt('bm-sel-code', `${lab.etiqueta || lab.etiqueta_mapa || ('LAB ' + lab.id)} · ${lab.codigo}`);
            setTxt('bm-sel-floor', lab.planta || 'Planta Baja');
            setTxt('bm-sel-name', lab.nombre || lab.corto || ('Laboratorio ' + lab.codigo));
            setTxt('bm-sel-free', freeCnt);
            setTxt('bm-sel-busy', busyCnt);
            setTxt('bm-sel-down', downCnt);
            setTxt('bm-sel-cap', totalCap);
            setTxt('bm-sel-grupo', lab.grupo || 'Abierto');
            setTxt('bm-sel-materia', lab.asignatura || 'Práctica Abierta de Ingeniería');
            setTxt('bm-sel-docente', 'Docente: ' + (lab.docente || 'Coordinación de Sistemas'));

            const canonBtn = document.getElementById('bm-sel-canon-btn');
            if (canonBtn) {
                canonBtn.textContent = lab.canon ? (lab.canon_estado || 'Cañón 4K Activo') : 'Sin Cañón';
                canonBtn.className = 'px-2.5 py-0.5 rounded-md border text-[11px] font-extrabold cursor-pointer hover:opacity-90 transition ' +
                    (lab.canon
                        ? 'bg-[#ECFDF5] text-[#047857] border-[#A7F3D0]'
                        : 'bg-[#FFF1F2] text-[#BE123C] border-[#FECDD3]');
                canonBtn.onclick = () => inspectProjector(lab.id);
            }

            const sesBadge = document.getElementById('bm-sel-session-badge');
            if (sesBadge) {
                sesBadge.textContent = lab.en_sesion_docente ? (lab.badge || 'En Clase / Sesión Activa') : 'Práctica Libre Abierta';
                sesBadge.className = 'px-2.5 py-0.5 rounded-md border text-[11px] font-extrabold ' +
                    (lab.en_sesion_docente
                        ? 'bg-[#FFFBEB] text-[#B45309] border-[#FDE68A]'
                        : 'bg-[#ECFDF5] text-[#047857] border-[#A7F3D0]');
            }

            const hwEl = document.getElementById('bm-sel-hardware');
            if (hwEl) {
                const hwList = Array.isArray(lab.hardware_lista) && lab.hardware_lista.length
                    ? lab.hardware_lista
                    : (Array.isArray(lab.hardware) ? lab.hardware : []);
                hwEl.textContent = lab.descripcion_equipo || hwList.join(' · ') || '20 estaciones de trabajo institucionales configuradas en red.';
            }

            const swWrap = document.getElementById('bm-sel-software');
            if (swWrap) {
                const swArr = Array.isArray(lab.software)
                    ? lab.software
                    : (Array.isArray(lab.software_lista) ? lab.software_lista : []);
                swWrap.innerHTML = swArr.slice(0, 6).map(s =>
                    `<span class="px-2 py-0.5 rounded-md bg-white border border-[#DCEAE5] text-[10px] font-bold text-[#0C3B32]">${escHtml(s)}</span>`
                ).join('');
            }

            const reqLink = document.getElementById('bm-sel-request-link');
            if (reqLink) {
                reqLink.href = `/salas/${encodeURIComponent(lab.codigo)}/peticiones`;
            }
            const detLink = document.getElementById('bm-sel-detail-link');
            if (detLink) {
                detLink.href = `/salas/${encodeURIComponent(lab.codigo)}`;
            }
            const gridBtn = document.getElementById('bm-sel-open-grid-btn');
            if (gridBtn) {
                gridBtn.onclick = () => {
                    if (window.LabTIPC && typeof window.LabTIPC.abrirMapa === 'function') {
                        window.LabTIPC.abrirMapa(lab.id);
                    }
                };
            }

            selectedLabPanel.classList.remove('hidden');
        }

        // Instanciador ligero bajo demanda para Nivel 3: mantiene como máximo 20 sillas y 20 PCs en escena (60 FPS)
        function unmountRoomInteriors(keepLabId = null) {
            document.querySelectorAll('.bm-3d-room-interior[data-interior-lab]').forEach(container => {
                if (keepLabId !== null && String(container.getAttribute('data-interior-lab')) === String(keepLabId)) {
                    return;
                }
                if (container.firstChild) {
                    container.textContent = '';
                    delete container.dataset.mounted;
                }
            });
        }

        function mountRoomInterior(lab) {
            if (!lab || !roomTpl || !sharedWorkstationProto) return;
            const container = document.querySelector(`.bm-3d-room-interior[data-interior-lab="${lab.id}"]`);
            if (!container) return;
            unmountRoomInteriors(lab.id);
            if (container.dataset.mounted === '1') return;

            const roomFrag = roomTpl.content.cloneNode(true);
            const projBtn = roomFrag.querySelector('.bm-3d-projector');
            if (projBtn) {
                const hasCanon = Boolean(lab.canon);
                projBtn.classList.add(hasCanon ? 'is-canon-active' : 'is-canon-inactive');
                projBtn.setAttribute('data-projector-lab-id', String(lab.id));
                projBtn.title = `Clic para ver ficha del Proyector / Cañón (${hasCanon ? 'Activo' : 'Inactivo'})`;
                projBtn.setAttribute('aria-label', `Inspeccionar Proyector de ${lab.codigo}`);
            }

            const topRow = roomFrag.querySelector('[data-instanced-row="top"]');
            const botRow = roomFrag.querySelector('[data-instanced-row="bottom"]');
            const topFrag = document.createDocumentFragment();
            const botFrag = document.createDocumentFragment();
            const pcs = Array.isArray(lab.pcs) ? lab.pcs : [];

            for (let i = 0; i < pcs.length && i < 20; i++) {
                const pc = pcs[i];
                const numPad = String(parseInt(pc.numero, 10) || (i + 1)).padStart(2, '0');
                const canonicalPcId = pc.id || `LAB${lab.id}-PC${numPad}`;
                const pcCode = pc.codigo || `PC-${numPad}`;
                const instance = sharedWorkstationProto.cloneNode(true);
                instance.setAttribute('data-pc-id', canonicalPcId);
                instance.setAttribute('data-lab-id', String(lab.id));
                instance.setAttribute('role', 'button');
                instance.setAttribute('tabindex', '0');
                instance.setAttribute('aria-label', `${lab.codigo || ('L-' + String(lab.id).padStart(2, '0'))} ${pcCode} (${pc.estado || 'disponible'})`);
                instance.title = `${pcCode} (${pc.estado || 'disponible'}) · Clic para ver hardware y software`;
                instance.addEventListener('click', (evt) => {
                    evt.preventDefault();
                    evt.stopPropagation();
                    const now = performance.now();
                    if (now - lastHandledClickAt < 140) return;
                    lastHandledClickAt = now;
                    inspectPc(canonicalPcId, String(lab.id));
                });
                instance.addEventListener('keydown', (evt) => {
                    if (evt.key === 'Enter' || evt.key === ' ') {
                        evt.preventDefault();
                        evt.stopPropagation();
                        inspectPc(canonicalPcId, String(lab.id));
                    }
                });
                const mon = instance.querySelector('.bm-3d-monitor');
                if (mon) {
                    mon.className = `bm-3d-monitor is-${pc.estado || 'disponible'}`;
                    mon.textContent = pc.numero || numPad;
                }
                if (i < 10) {
                    topFrag.appendChild(instance);
                } else {
                    botFrag.appendChild(instance);
                }
            }

            if (topRow) topRow.appendChild(topFrag);
            if (botRow) botRow.appendChild(botFrag);

            const footer = roomFrag.querySelector('[data-instanced-footer]');
            if (footer) {
                const freeCnt = lab.conteo ? lab.conteo.disponible : (lab.libres ?? 0);
                const busyCnt = lab.conteo ? lab.conteo.ocupado : (lab.ocupadas ?? 0);
                footer.innerHTML = lab.en_sesion_docente
                    ? `<span class="font-bold text-status-occupied truncate">En Clase</span><span class="font-bold text-status-occupied shrink-0">${busyCnt} Ocup</span>`
                    : `<span class="font-bold text-status-available">${freeCnt} Equipos disp.</span><span class="text-status-occupied font-bold">${busyCnt} Ocup</span>`;
            }

            container.textContent = '';
            container.appendChild(roomFrag);
            container.dataset.mounted = '1';
        }

        function processHoverMove(e) {
            moveRafId = null;
            if (isDestroyed || dragging || !e) return;

            if (isExteriorMode && e.target === extCanvas) {
                const hit = raycastBuilding(e.clientX, e.clientY);
                const wasHover = hoverBuilding;
                hoverBuilding = Boolean(hit);
                extCanvas.style.cursor = hoverBuilding ? 'pointer' : 'grab';
                if (cursorTooltip) {
                    if (hoverBuilding) {
                        const vpRect = viewport.getBoundingClientRect();
                        cursorTooltip.classList.add('is-visible');
                        cursorTooltip.style.left = Math.round(e.clientX - vpRect.left + 14) + 'px';
                        cursorTooltip.style.top = Math.round(e.clientY - vpRect.top + 14) + 'px';
                    } else {
                        cursorTooltip.classList.remove('is-visible');
                    }
                }
                if (wasHover !== hoverBuilding) startLerp();
            } else if (cursorTooltip) {
                cursorTooltip.classList.remove('is-visible');
            }

            // Hover sobre estructuras 3D de laboratorios en Nivel 2
            if (!isExteriorMode && hoverCard) {
                const roomEl = e.target && e.target.closest ? e.target.closest('.bm-3d-room[data-3d-lab-id]') : null;
                if (roomEl && !roomEl.classList.contains('is-interior-open')) {
                    const lId = roomEl.getAttribute('data-3d-lab-id');
                    if (hoveredLabId !== lId) {
                        hoveredLabId = lId;
                        populateLabHoverCard(lId);
                    }
                    hoverCard.classList.add('is-visible');
                    positionLabHoverCard(e.clientX, e.clientY);
                } else {
                    hideLabHoverCard();
                }
            }
        }

        function handleSceneActivation(primaryTarget, fallbackTarget = null, clientX = null, clientY = null) {
            const now = performance.now();
            if (now - lastHandledClickAt < 140) return true;

            const activeFallback = (fallbackTarget && (now - downTargetTime < 900)) ? fallbackTarget : null;
            const pointEls = (typeof clientX === 'number' && typeof clientY === 'number' && typeof document.elementsFromPoint === 'function')
                ? document.elementsFromPoint(clientX, clientY)
                : [];

            const resolveClosest = (selector) => {
                if (primaryTarget && typeof primaryTarget.closest === 'function') {
                    const found = primaryTarget.closest(selector);
                    if (found) return found;
                }
                if (activeFallback && typeof activeFallback.closest === 'function') {
                    const found = activeFallback.closest(selector);
                    if (found) return found;
                }
                for (let i = 0; i < pointEls.length; i++) {
                    const el = pointEls[i];
                    if (el && typeof el.closest === 'function') {
                        const found = el.closest(selector);
                        if (found) return found;
                    }
                }
                return null;
            };

            const projEl = resolveClosest('.bm-3d-projector[data-projector-lab-id]');
            if (projEl) {
                lastHandledClickAt = now;
                downTarget = null;
                inspectProjector(projEl.getAttribute('data-projector-lab-id'));
                return true;
            }

            const deskEl = resolveClosest('.bm-3d-desk-unit[data-pc-id]');
            if (deskEl) {
                lastHandledClickAt = now;
                downTarget = null;
                inspectPc(deskEl.getAttribute('data-pc-id'), deskEl.getAttribute('data-lab-id'));
                return true;
            }

            const roomEl = resolveClosest('.bm-3d-room[data-3d-lab-id]');
            if (roomEl) {
                lastHandledClickAt = now;
                downTarget = null;
                openLabCard(roomEl.getAttribute('data-3d-lab-id'));
                return true;
            }

            return false;
        }

        let downClientX = 0;
        let downClientY = 0;

        if (viewport) {
            viewport.addEventListener('pointerdown', (e) => {
                downTarget = e.target;
                downTargetTime = performance.now();
                downClientX = e.clientX;
                downClientY = e.clientY;
                if (e.target.closest('button, a, #bm-3d-selected-lab-panel, .bm-3d-projector, .bm-3d-desk-unit')) {
                    dragging = false;
                    dragMoved = false;
                    return;
                }
                activePointers.set(e.pointerId, { x: e.clientX, y: e.clientY, type: e.pointerType });
                if (activePointers.size === 2) {
                    const pts = Array.from(activePointers.values());
                    pinchStartDist = Math.hypot(pts[1].x - pts[0].x, pts[1].y - pts[0].y) || 1;
                    pinchStartScale = tgt.scale;
                    dragging = true;
                    dragMoved = true;
                    viewport.classList.add('is-dragging');
                    hideLabHoverCard();
                    if (cursorTooltip) cursorTooltip.classList.remove('is-visible');
                    return;
                }
                dragging = true;
                dragMoved = false;
                dragDist = 0;
                downTime = performance.now();
                startX = e.clientX;
                startY = e.clientY;
                hideLabHoverCard();
            }, { passive: true, signal: sig });

            viewport.addEventListener('touchmove', (e) => {
                if (e.target && e.target.closest('#bm-3d-selected-lab-panel')) return;
                if (dragging || activePointers.size > 0) {
                    e.preventDefault();
                }
            }, { passive: false, signal: sig });

            window.addEventListener('pointermove', (e) => {
                if (isDestroyed) return;
                if (activePointers.has(e.pointerId)) {
                    activePointers.set(e.pointerId, { x: e.clientX, y: e.clientY, type: e.pointerType });
                }

                if (activePointers.size === 2) {
                    const pts = Array.from(activePointers.values());
                    const curDist = Math.hypot(pts[1].x - pts[0].x, pts[1].y - pts[0].y);
                    if (pinchStartDist > 0 && curDist > 0) {
                        const ratio = curDist / pinchStartDist;
                        const scaledDelta = (ratio - 1) * orbitControls.zoomSpeed;
                        tgt.scale = Math.max(
                            orbitControls.minScale,
                            Math.min(orbitControls.maxScale, pinchStartScale * (1 + scaledDelta))
                        );
                        startLerp();
                    }
                    return;
                }

                if (!dragging) {
                    pendingPointerEvt = { clientX: e.clientX, clientY: e.clientY, target: e.target };
                    if (!moveRafId) {
                        moveRafId = requestAnimationFrame(() => processHoverMove(pendingPointerEvt));
                    }
                    return;
                }

                const dx = e.clientX - startX;
                const dy = e.clientY - startY;
                dragDist += Math.hypot(dx, dy);
                startX = e.clientX;
                startY = e.clientY;

                // No rotar el rig 3D antes de confirmar arrastre real (> 5px), evitando que los clics/taps fallen
                if (!dragMoved) {
                    if (dragDist <= 5) {
                        return;
                    }
                    dragMoved = true;
                    viewport.classList.add('is-dragging');
                    if (cursorTooltip) cursorTooltip.classList.remove('is-visible');
                    hideLabHoverCard();
                }

                const isTouch = e.pointerType === 'touch' || e.pointerType === 'pen';
                const speedFactor = orbitControls.rotateSpeed * (isTouch ? orbitControls.touchRotateMultiplier : 1);
                const nextRotZ = tgt.rotZ + dx * (0.34 * speedFactor);
                const nextRotX = tgt.rotX - dy * (0.26 * speedFactor);

                tgt.rotZ = Math.max(orbitControls.minAzimuthDeg, Math.min(orbitControls.maxAzimuthDeg, nextRotZ));
                tgt.rotX = Math.max(orbitControls.minPolarDeg, Math.min(orbitControls.maxPolarDeg, nextRotX));
                startLerp();
            }, { passive: true, signal: sig });

            const stopDrag = (e) => {
                if (e && typeof e.pointerId === 'number') {
                    activePointers.delete(e.pointerId);
                } else {
                    activePointers.clear();
                }

                if (activePointers.size === 1) {
                    const remaining = Array.from(activePointers.values())[0];
                    startX = remaining.x;
                    startY = remaining.y;
                    pinchStartDist = 0;
                    return;
                }
                pinchStartDist = 0;

                const savedDownTarget = downTarget;
                const moveDelta = e ? Math.hypot((e.clientX || 0) - downClientX, (e.clientY || 0) - downClientY) : 0;

                if (!dragging) {
                    if (!isExteriorMode && savedDownTarget && moveDelta <= 12) {
                        const hitInteractive = (savedDownTarget.closest && savedDownTarget.closest('.bm-3d-desk-unit[data-pc-id], .bm-3d-projector[data-projector-lab-id]'))
                            || (e && e.target && e.target.closest && e.target.closest('.bm-3d-desk-unit[data-pc-id], .bm-3d-projector[data-projector-lab-id]'));
                        if (hitInteractive) {
                            handleSceneActivation(e && e.target, savedDownTarget, e ? e.clientX : null, e ? e.clientY : null);
                        }
                    }
                    return;
                }
                dragging = false;
                viewport.classList.remove('is-dragging');

                const elapsed = performance.now() - downTime;
                const wasCleanClick = !dragMoved && dragDist <= 6 && elapsed < 650;

                if (wasCleanClick && isExteriorMode && e && (e.target === extCanvas || savedDownTarget === extCanvas)) {
                    const hit = raycastBuilding(e.clientX, e.clientY);
                    if (hit) {
                        if (cursorTooltip) cursorTooltip.classList.remove('is-visible');
                        hoverBuilding = false;
                        const targetFloor = hit.floor || 'pb';
                        setFloor(targetFloor);
                        return;
                    }
                }

                if (wasCleanClick && !isExteriorMode) {
                    handleSceneActivation(e && e.target, savedDownTarget, e ? e.clientX : null, e ? e.clientY : null);
                }

                if (dragMoved) {
                    setTimeout(() => { dragMoved = false; }, 60);
                }
            };
            window.addEventListener('pointerup', stopDrag, { passive: true, signal: sig });
            window.addEventListener('pointercancel', stopDrag, { passive: true, signal: sig });

            if (extCanvas) {
                extCanvas.addEventListener('pointerleave', () => {
                    hoverBuilding = false;
                    if (cursorTooltip) cursorTooltip.classList.remove('is-visible');
                    startLerp();
                }, { signal: sig });
            }

            viewport.addEventListener('pointerleave', () => {
                hideLabHoverCard();
            }, { signal: sig });

            viewport.addEventListener('wheel', (e) => {
                e.preventDefault();
                const step = 0.085 * orbitControls.zoomSpeed;
                tgt.scale = Math.max(
                    orbitControls.minScale,
                    Math.min(orbitControls.maxScale, tgt.scale + (e.deltaY < 0 ? step : -step))
                );
                startLerp();
            }, { passive: false, signal: sig });
        }

        window.addEventListener('resize', () => {
            renderRig();
        }, { signal: sig });
        window.addEventListener('gl:theme-changed', () => {
            if (isExteriorMode) renderExteriorWebGL();
        }, { signal: sig });

        window.addEventListener('labti:pc-updated', () => {
            if (activeInteriorLabId) {
                const activeLab = getLabsData().find(l => String(l.id) === String(activeInteriorLabId));
                if (activeLab) populateSelectedLabPanel(activeLab);
            }
        }, { signal: sig });

        if (sceneContainer) {
            sceneContainer.addEventListener('click', (e) => {
                if (dragMoved) {
                    e.stopPropagation();
                    return;
                }
                if (handleSceneActivation(e.target, downTarget, e.clientX, e.clientY)) {
                    e.stopPropagation();
                }
            }, { signal: sig });
        }

        function updateNavButtons(activeMode) {
            const activeCls = 'px-3.5 py-1.5 rounded-full text-xs font-extrabold transition cursor-pointer inline-flex items-center gap-1.5 bg-[#0D4A3E] text-white shadow-xs';
            const idleCls = 'px-3.5 py-1.5 rounded-full text-xs font-extrabold transition cursor-pointer inline-flex items-center gap-1.5 text-[#526E68] hover:text-[#0C3B32] hover:bg-white/70';

            const pbBtn = document.getElementById('btn-3d-pb');
            const paBtn = document.getElementById('btn-3d-pa');
            if (extBtn) extBtn.className = activeMode === 'exterior' ? activeCls : idleCls;
            if (pbBtn) pbBtn.className = activeMode === 'pb' ? activeCls : idleCls;
            if (paBtn) paBtn.className = activeMode === 'pa' ? activeCls : idleCls;

            if (floatingBackLevel2Btn) {
                floatingBackLevel2Btn.classList.toggle('hidden', activeMode === 'exterior' || !activeInteriorLabId);
            }
        }

        const ROOM_LOCAL_OFFSETS = [446, 278, 110, -58, -226];

        function centerCamera() {
            if (activeInteriorLabId) {
                let roomIdx = 0;
                document.querySelectorAll('.bm-3d-room').forEach(r => {
                    if (String(r.getAttribute('data-3d-lab-id')) === String(activeInteriorLabId)) {
                        roomIdx = parseInt(r.getAttribute('data-3d-lab-idx') || '0', 10);
                    }
                });
                const localX = ROOM_LOCAL_OFFSETS[roomIdx] !== undefined ? ROOM_LOCAL_OFFSETS[roomIdx] : 0;
                tgt.scale = 1.36;
                tgt.panX = Math.round(localX * tgt.scale * 0.994);
                tgt.rotX = 46;
                tgt.rotZ = -6;
            } else if (isExteriorMode) {
                tgt.panX = 0;
                tgt.rotX = 54;
                tgt.rotZ = -18;
                tgt.scale = 0.95;
            } else {
                tgt.panX = 0;
                tgt.rotX = 50;
                tgt.rotZ = -14;
                tgt.scale = 1.02;
            }
            startLerp();
        }

        function showExterior() {
            hideLabHoverCard();
            hideSelectedLabPanel();
            if (cursorTooltip) cursorTooltip.classList.remove('is-visible');
            hoverBuilding = false;
            activeInteriorLabId = null;
            unmountRoomInteriors();
            document.querySelectorAll('.bm-3d-room').forEach(r => {
                r.classList.remove('is-selected', 'is-interior-open');
            });
            document.querySelectorAll('[data-dir-lab-row]').forEach(el => el.classList.remove('is-dir-active'));

            isExteriorMode = true;
            if (sceneContainer) sceneContainer.classList.add('hidden');
            if (exteriorContainer) exteriorContainer.classList.remove('hidden');

            tgt.panX = 0;
            tgt.rotX = 54;
            tgt.rotZ = -18;
            tgt.scale = 0.95;
            updateNavButtons('exterior');
            renderRig();
            startLerp();
        }

        function lockScrollDuringSceneChange(fn) {
            const sx = window.scrollX;
            const sy = window.scrollY;
            fn();
            if (window.scrollX !== sx || window.scrollY !== sy) {
                window.scrollTo({ left: sx, top: sy, behavior: 'instant' });
            }
            requestAnimationFrame(() => {
                if (window.scrollX !== sx || window.scrollY !== sy) {
                    window.scrollTo({ left: sx, top: sy, behavior: 'instant' });
                }
            });
        }

        function setFloor(mode) {
            if (!pbEl || !paEl) return;
            lockScrollDuringSceneChange(() => {
                hideLabHoverCard();
                hideSelectedLabPanel();
                if (cursorTooltip) cursorTooltip.classList.remove('is-visible');
                hoverBuilding = false;
                activeInteriorLabId = null;
                unmountRoomInteriors();

                document.querySelectorAll('.bm-3d-room').forEach(r => {
                    r.classList.remove('is-selected', 'is-interior-open');
                });
                document.querySelectorAll('[data-dir-lab-row]').forEach(el => el.classList.remove('is-dir-active'));

                if (isExteriorMode) {
                    isExteriorMode = false;
                    if (exteriorContainer) exteriorContainer.classList.add('hidden');
                    if (sceneContainer) sceneContainer.classList.remove('hidden');
                }

                tgt.panX = 0;
                tgt.rotX = 50;
                tgt.rotZ = -14;
                tgt.scale = 1.02;

                pbEl.classList.toggle('hidden', mode === 'pa');
                paEl.classList.toggle('hidden', mode === 'pb');
                updateNavButtons(mode);
                renderRig();
                startLerp();
            });
        }

        // NIVEL 3: Enfoca el salón seleccionado en 3D, instancia sus 20 sillas y 20 PCs y despliega su ficha informativa sin auto-scroll
        function openLabCard(labId) {
            const labsData = getLabsData();
            const lab = labsData.find(l => String(l.id) === String(labId) || String(l.codigo) === String(labId));
            if (!lab) return;

            lockScrollDuringSceneChange(() => {
                hideLabHoverCard();

                const targetFloorMode = lab.planta === 'Planta Alta' ? 'pa' : 'pb';
                if (isExteriorMode) {
                    setFloor(targetFloorMode);
                } else if (lab.planta === 'Planta Alta' && paEl && paEl.classList.contains('hidden')) {
                    setFloor('pa');
                } else if (lab.planta === 'Planta Baja' && pbEl && pbEl.classList.contains('hidden')) {
                    setFloor('pb');
                }

                mountRoomInterior(lab);
                populateSelectedLabPanel(lab);

                activeInteriorLabId = lab.id;
                let roomIdx = 0;
                document.querySelectorAll('.bm-3d-room').forEach(r => {
                    const match = String(r.getAttribute('data-3d-lab-id')) === String(lab.id);
                    r.classList.toggle('is-selected', match);
                    r.classList.toggle('is-interior-open', match);
                    if (match) roomIdx = parseInt(r.getAttribute('data-3d-lab-idx') || '0', 10);
                });
                document.querySelectorAll('[data-dir-lab-row]').forEach(row => {
                    const match = String(row.getAttribute('data-dir-lab-row')) === String(lab.id);
                    row.classList.toggle('is-dir-active', match);
                });

                const localX = ROOM_LOCAL_OFFSETS[roomIdx] !== undefined ? ROOM_LOCAL_OFFSETS[roomIdx] : 0;
                tgt.scale = 1.36;
                tgt.panX = Math.round(localX * tgt.scale * 0.994);
                tgt.rotX = 46;
                tgt.rotZ = -6;
                updateNavButtons(targetFloorMode);
                startLerp();
            });
        }

        function inspectPc(pcId, labId = null) {
            document.querySelectorAll('.bm-3d-desk-unit.is-pc-active').forEach(el => el.classList.remove('is-pc-active'));
            document.querySelectorAll(`.bm-3d-desk-unit[data-pc-id="${pcId}"]`).forEach(el => el.classList.add('is-pc-active'));
            if (window.LabTIPC && typeof window.LabTIPC.abrirFicha === 'function') {
                window.LabTIPC.abrirFicha(pcId, labId || activeInteriorLabId);
            } else if (window.BM && window.BM.openPcById) {
                window.BM.openPcById(pcId);
            }
        }

        function inspectProjector(labId) {
            if (window.LabTIPC && typeof window.LabTIPC.abrirFichaProyector === 'function') {
                window.LabTIPC.abrirFichaProyector(labId);
            }
        }

        function closeLabCard() {
            hideLabHoverCard();
            hideSelectedLabPanel();
            activeInteriorLabId = null;
            unmountRoomInteriors();
            document.querySelectorAll('.bm-3d-room').forEach(r => {
                r.classList.remove('is-selected', 'is-interior-open');
            });
            document.querySelectorAll('[data-dir-lab-row]').forEach(el => el.classList.remove('is-dir-active'));
            tgt.panX = 0;
            tgt.rotX = 50;
            tgt.rotZ = -14;
            tgt.scale = 1.02;
            const currentFloorMode = (paEl && !paEl.classList.contains('hidden')) ? ((pbEl && !pbEl.classList.contains('hidden')) ? 'both' : 'pa') : 'pb';
            updateNavButtons(currentFloorMode);
            startLerp();
        }

        function pauseFrames() {
            if (animId) {
                cancelAnimationFrame(animId);
                animId = null;
            }
            if (moveRafId) {
                cancelAnimationFrame(moveRafId);
                moveRafId = null;
            }
        }

        function destroy() {
            if (isDestroyed) return;
            isDestroyed = true;
            pauseFrames();
            lifecycleCtrl.abort();
            hideLabHoverCard();
            unmountRoomInteriors();
            if (gl) {
                try {
                    if (glVbo) gl.deleteBuffer(glVbo);
                    if (glProgram) gl.deleteProgram(glProgram);
                    const loseExt = gl.getExtension('WEBGL_lose_context');
                    if (loseExt) loseExt.loseContext();
                } catch (e) {}
                gl = null;
            }
        }

        // Detener requestAnimationFrame al ocultar pestaña o al navegar hacia otra vista / Dashboard
        document.addEventListener('visibilitychange', () => {
            if (document.hidden) {
                pauseFrames();
            } else if (!isDestroyed) {
                renderRig();
            }
        }, { signal: sig });

        document.addEventListener('click', (e) => {
            const link = e.target && e.target.closest ? e.target.closest('a[href]') : null;
            if (!link || link.target || e.defaultPrevented) return;
            try {
                const u = new URL(link.href, window.location.origin);
                if (u.origin === window.location.origin && u.pathname !== '/' && u.pathname !== '/inicio') {
                    pauseFrames();
                }
            } catch (err) {}
        }, { capture: true, signal: sig });

        window.addEventListener('pagehide', destroy, { once: true });
        window.addEventListener('beforeunload', destroy, { once: true });

        const threeMaterials = {
            floorLab: { color: 0xB0B7BD, roughness: 0.5, metalness: 0.05 },
            floorHallway: { color: 0xD5D8DC, roughness: 0.35, metalness: 0.1 },
            wallPlaster: { color: 0xECEFF1, roughness: 0.65, metalness: 0.0 },
            wallTrim: { color: 0x374151, roughness: 0.4, metalness: 0.3 },
            door: { color: 0x8D6E63, roughness: 0.55, metalness: 0.05 },
            windowGlass: { color: 0x88A0B0, transparent: true, opacity: 0.4, roughness: 0.1, metalness: 0.8 },
            deskSurface: { color: 0xE5E7EB, roughness: 0.4, metalness: 0.05 },
            deskLegs: { color: 0x374151, roughness: 0.5, metalness: 0.4 },
            chassis: { color: 0x1F2937, roughness: 0.5, metalness: 0.2 },
            stairs: { color: 0x2D3748, roughness: 0.6, metalness: 0.1 },
            stairsRailing: { color: 0x9CA3AF, roughness: 0.25, metalness: 0.85 },
            restroom: { color: 0xCBD5E1, roughness: 0.4, metalness: 0.05 },
            serverFloor: { color: 0x4A5568, roughness: 0.55, metalness: 0.1 },
            serverRacks: { color: 0x1F2937, roughness: 0.4, metalness: 0.4 },
            signBoard: { color: 0x1F2937, roughness: 0.3, metalness: 0.2 },
            monitorFree: { color: 0x10B981, emissive: 0x10B981, emissiveIntensity: 0.95, roughness: 0.2 },
            monitorBusy: { color: 0xF59E0B, emissive: 0xF59E0B, emissiveIntensity: 0.95, roughness: 0.2 },
            monitorDown: { color: 0xEF4444, emissive: 0xEF4444, emissiveIntensity: 0.95, roughness: 0.2 },
            floor: { color: 0xB0B7BD, roughness: 0.5, metalness: 0.05 },
            wall: { color: 0xECEFF1, roughness: 0.65, metalness: 0.0 },
            desk: { color: 0xE5E7EB, roughness: 0.4, metalness: 0.05 },
            servers: { color: 0x1F2937, roughness: 0.4, metalness: 0.4 }
        };
        window.LabTI3DMaterials = threeMaterials;

        initExteriorWebGL();
        renderExteriorWebGL();

        window.LabTI3D = {
            showExterior,
            setFloor,
            centerCamera,
            openLabCard,
            closeLabCard,
            inspectPc,
            inspectProjector,
            destroy,
            materials: threeMaterials,
            controls: orbitControls,
            setPreset(rx, rz, sc, px = 0) {
                tgt.rotX = rx;
                tgt.rotZ = rz;
                tgt.scale = sc;
                tgt.panX = px;
                startLerp();
            },
            zoom(delta) {
                tgt.scale = Math.max(orbitControls.minScale, Math.min(orbitControls.maxScale, tgt.scale + delta * orbitControls.zoomSpeed));
                startLerp();
            }
        };
    })();
</script>
