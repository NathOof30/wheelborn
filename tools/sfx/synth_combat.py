"""Sons de combat de Wheelborn (T5.2) : souffle d'air + choc sourd, sans aigus métalliques.

Usage : python tools/sfx/synth_combat.py public/audio/sfx   (nécessite numpy)
Affiche ensuite, pour chaque fichier, la part d'énergie au-dessus de 4 kHz (à garder sous ~5 %).
"""
import sys
import wave

import numpy as np

SR = 22050
OUT = sys.argv[1]
rng = np.random.default_rng(7)


def t_axis(duration):
    return np.arange(int(SR * duration)) / SR


def lowpass(signal, cutoff):
    """Passe-bas un pôle, cutoff fixe ou tableau (balayage)."""
    cutoff = np.broadcast_to(np.asarray(cutoff, dtype=float), signal.shape)
    alpha = 1 - np.exp(-2 * np.pi * cutoff / SR)
    out = np.empty_like(signal)
    acc = 0.0
    for i, (x, a) in enumerate(zip(signal, alpha)):
        acc += a * (x - acc)
        out[i] = acc
    return out


def whoosh(duration, start_cut, peak_cut, end_cut, peak_at=0.45):
    t = t_axis(duration)
    p = t / duration
    cut = np.where(p < peak_at,
                   start_cut + (peak_cut - start_cut) * (p / peak_at),
                   peak_cut + (end_cut - peak_cut) * ((p - peak_at) / (1 - peak_at)))
    noise = rng.standard_normal(len(t))
    # Deux passes de passe-bas moins un passe-bas plus grave = bande douce, sans sifflement
    band = lowpass(lowpass(noise, cut), cut) - lowpass(noise, cut * 0.25)
    env = np.sin(np.pi * np.clip(p, 0, 1)) ** 1.6
    return band * env


def thump(duration, f_start, f_end, decay, click=0.25):
    t = t_axis(duration)
    freq = f_end + (f_start - f_end) * np.exp(-t / 0.035)
    phase = 2 * np.pi * np.cumsum(freq) / SR
    body = np.sin(phase) * np.exp(-t / decay)
    attack = np.minimum(1, t / 0.002)
    # Petit claquement de contact, filtré bas pour rester mat
    knock = lowpass(lowpass(rng.standard_normal(len(t)), 2200), 2200) * np.exp(-t / 0.012) * click * 9
    # Harmonique 2 : rend le choc audible sur un haut-parleur de portable qui ne descend pas sous 200 Hz
    body = body + 0.45 * np.sin(2 * phase) * np.exp(-t / (decay * 0.6))
    return (body + knock) * attack


def place(total, *parts):
    out = np.zeros(int(SR * total))
    for offset, sig, gain in parts:
        i = int(SR * offset)
        n = min(len(sig), len(out) - i)
        out[i:i + n] += sig[:n] * gain
    return out


def finish(sig, peak=0.7):
    sig = np.tanh(sig / np.max(np.abs(sig)) * 1.3)
    fade = min(len(sig), int(SR * 0.02))
    sig[-fade:] *= np.linspace(1, 0, fade)
    return sig / np.max(np.abs(sig)) * peak


def save(name, sig):
    data = (sig * 32767).astype('<i2')
    with wave.open(f"{OUT}/{name}.wav", 'wb') as w:
        w.setnchannels(1)
        w.setsampwidth(2)
        w.setframerate(SR)
        w.writeframes(data.tobytes())


# Trois coups normaux légèrement différents (hauteur, souffle)
for i, (f0, f1, cut) in enumerate([(230, 95, 1100), (205, 85, 1000), (255, 105, 1200)], start=1):
    save(f"sword-hit-{i}", finish(place(0.32,
        (0.0, whoosh(0.11, 250, cut, 300), 0.55),
        (0.07, thump(0.25, f0, f1, 0.055, click=0.4), 1.0),
    )))

# Critique : souffle plus ample et double impact, plus grave et plus long
save("sword-crit", finish(place(0.5,
    (0.0, whoosh(0.15, 250, 1100, 300), 0.6),
    (0.09, thump(0.38, 260, 75, 0.11, click=0.5), 1.0),
    (0.15, thump(0.3, 170, 60, 0.09, click=0.2), 0.55),
), peak=0.75))

# Esquive : un passage d'air, rien ne touche
save("dodge", finish(whoosh(0.24, 300, 1300, 350, peak_at=0.4), peak=0.55))

# K.O. : grondement grave qui retombe
t = t_axis(0.8)
rumble = lowpass(lowpass(rng.standard_normal(len(t)), 260), 260) * np.exp(-t / 0.22) * 4
save("ko", finish(place(0.8,
    (0.0, whoosh(0.16, 200, 700, 250), 0.45),
    (0.1, thump(0.7, 200, 50, 0.24, click=0.45), 1.0),
    (0.1, rumble, 0.6),
), peak=0.8))

# Contrôle : part de l'énergie au-dessus de 4 kHz (ce qui « fait mal aux oreilles »)
import glob, os
for f in sorted(glob.glob(f"{OUT}/*.wav")):
    with wave.open(f) as w:
        x = np.frombuffer(w.readframes(w.getnframes()), dtype='<i2').astype(float)
    spec = np.abs(np.fft.rfft(x)) ** 2
    freqs = np.fft.rfftfreq(len(x), 1 / SR)
    high = spec[freqs > 4000].sum() / spec.sum()
    centroid = (spec * freqs).sum() / spec.sum()
    print(f"{os.path.basename(f):18s} {len(x)/SR:.2f}s {os.path.getsize(f)//1024:3d} Ko  >4kHz {high*100:4.1f}%  centroïde {centroid:5.0f} Hz")
