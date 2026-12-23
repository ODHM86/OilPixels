# Engineering model notes

## Units and assumptions

Inputs are field units, absolute pressure psia, oil rate STB/day, measured length ft, pipe inside diameter and absolute roughness in inches, viscosity cP. All pipe momentum calculations convert to SI internally (Pa, m, kg, s, Pa·s). Standard conditions for gas conversion: 14.7 psia and 60 °F, ideal Z at standard conditions. Database production stores standard volumes per calendar day, not actual reservoir flow rates.

- `1 psi = 6894.757293168 Pa`; `1 ft = 0.3048 m`; `1 bbl = 0.158987294928 m³`; `1 cP = 0.001 Pa·s`.
- For single-phase oil, actual volumetric rate = standard oil rate × Bo; divide by 86400 seconds/day and pipe area for velocity.
- Darcy–Weisbach pressure loss = f_D ρ v² L/(2D); gravity = ρg L sin(θ). Use f_D=64/Re in laminar conditions, Haaland for turbulent flow, linear blending in transition. Haaland is a Darcy factor, not Fanning. No gravitational conversion constant is needed in SI. Signed angle describes flow direction from the inlet (bottomhole) toward the outlet (wellhead); the traverse integrates from outlet toward inlet.
- Composite Vogel joins the linear PI branch at Pb to the saturated Vogel branch with matched first derivative. If reservoir pressure is below Pb, use Pr as the branch junction. AOFP is the extrapolation to zero absolute pressure, not a physical operating constraint.
- Beggs–Brill: homogeneous oil/water liquid phase plus free gas; free gas rate = max(0, producing GOR − Rs) × standard oil rate. Pressure-dependent black-oil properties, constant temperature and Z; empirical holdup with inclination correction, friction multiplier and approximate acceleration correction. The implementation clamps holdup to physical bounds and uses a rough-pipe Haaland extension; this is not the exact original smooth-pipe method. At zero rate a static oil-filled column is assumed, not a solved multiphase equilibrium. Regime transitions may produce discontinuities: bracketed roots are accepted only if residual < 0.001 psi. Results marked with invalid samples or no roots require engineering inspection. A low/negative producing GOR below dissolved Rs is not a mass-balanced black-oil composition and should not be used for multiphase predictions.
- PVT: Standing bubble-point and saturated Rs, Bo; exponential compression above Pb with supplied Co. Beggs–Robinson saturated viscosity, Vasquez–Beggs undersaturated correction; constant supplied Z with Lee gas viscosity; water density based on supplied SG/Bw. Correlation validity limits need project-specific enforcement. PVT bubble point at zero Rs is an artificial limit, not a calibrated dead-oil model.
- PR EOS: SI component properties for five selected pure hydrocarbons, quadratic mixing with BIC=0, Wilson initial K, Rachford–Rice split and fugacity iteration. No phase stability test. A converged iterative split may be metastable or trivial and is not sufficient for scientific prediction. Composition rows for a missing phase are hypothetical.
- Arps: q = qi/(1+b Di t)^(1/b), explicit exponential and harmonic branches, with cumulative integrated analytically and multiplied by 365.25 days/year. Nominal decline (fraction/year). b>1 extrapolations require terminal decline and economic constraints.
- Oil balance: F=Np[Bo+(Rp−Rs)Bg]+WpBw−WiBw−GiBg; Eo=(Bo−Boi)+(Rsi−Rs)Bg; N=(F−We)/Eo. Bg is rb/scf (divide rb/Mscf by 1000); no initial gas cap, connate-water or rock expansion. Inputs must use consistent reservoir and reference conditions.
- Archie: Sw=(a Rw/(Rt φ^m))^(1/n), clean formation only. Raw and clipped Sw are both reported.
- Horizontal PI: steady-state equivalent drainage ellipse (Joshi-type), homogeneous anisotropic reservoir, no skin. Experimental and unverified against published cases.
- Minimum curvature: angles in degrees, conversion to radians, ratio factor 2 tan(dogleg/2)/dogleg, zero-dogleg limit 1.

## Literature

See `database/references.json` for original bibliographic metadata. Additional implementation cross-checks:

- https://wiki.whitson.com/pipeflow/correlations/beggs_brill/index.html
- https://www.ihsenergy.ca/support/documentation_ca/Harmony/content/html_files/reference_material/calculations_and_correlations/pressure_loss_calculations.htm
- https://www.ihsenergy.ca/support/documentation_ca/WellTest/content/html_files/reference_materials/calculations_correlations/oil_correlations.htm

No full-text papers have been included. OnePetro library coverage and exact empirical validity ranges need further review.
