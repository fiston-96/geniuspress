// Caisse plein écran de la boutique (App\Http\Controllers\Admin\Shop\PosController).
// Les données de départ (session, réglages, adresses, dictionnaire) viennent du JSON #gp-boot.
import { createRoot } from 'react-dom/client';
import Pos from './Pos';

const boot = JSON.parse(document.getElementById('gp-boot').textContent);
createRoot(document.getElementById('pos')).render(<Pos boot={boot} />);
