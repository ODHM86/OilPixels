# Validation status and acceptance gates

This release was checked using PHP 8.4 CLI. The numerical test suite uses analytical identities, synthetic data, and smoke tests for all registered calculation screens. Passing these tests does **not** establish empirical accuracy for Beggs–Brill, Standing PVT, PR flash or horizontal productivity. Full original papers and their published examples were not all accessible or verified. The database reference catalog includes both implemented and planned algorithms.

## Required acceptance tests before public production use

- Install on a fresh MySQL 8.4 instance with PDO MySQL; validate the wizard, login, configuration permissions and protected document root. Confirm that a second installer request cannot reinitialize the application.
- Add field, reservoir, fluid, and well. Import example CSV. Reopen saved cases; compare input and result snapshots against CLI outputs. Confirm duplicate CSV rolls back and incorrect CSRF token is rejected. Confirm authentication protects every data route.
- Cross-check oil and gas properties against laboratory measurements and published Standing / Beggs–Robinson / Lee examples, including bubble-point continuity and regional applicability. Confirm gas base conditions and viscosity conversion.
- Compare single-phase and multiphase pressure traverses against measured data and independently implemented benchmarks over vertical, horizontal and downward inclinations; test regime discontinuities, low-flow limit, critical-flow warnings and step-size convergence.
- Validate PR flash against known equilibrium reference cases with a separate stability solver, including one-phase and near-critical systems. Do not treat numerical convergence as proof of stability.
- Verify horizontal-well inflow against published Joshi examples; validate actual well geometry and drainage assumptions.
- Confirm complete reservoir cumulative volumes, fluid data and injection/aquifer assumptions for material balance. Run multiple independent cases.
- Perform security review, deployment tests, backup and restore testing, and access control hardening. Add audit trails, edits and role management before multi-user use.

## Numerical test output

```
PASS Notebook composite Vogel AOFP
PASS Bubble-point continuity
PASS IPR inverse across pressure range
PASS Saturated reservoir IPR
PASS Zero and laminar friction
PASS Static vertical hydrostatic solution
PASS Horizontal pipe gravity is zero
PASS Laminar Darcy pressure loss matches Hagen–Poiseuille
PASS Nodal operating residual
PASS Nodal no natural flow
PASS PVT saturation continuity and Rs cap
PASS Beggs–Brill horizontal single-liquid limit
PASS Beggs–Brill pressure traverse step refinement (synthetic)
PASS Exponential decline analytic cumulative
PASS Harmonic and constant decline
PASS Material balance simple synthetic case
PASS Archie known saturation
PASS PR cubic roots
PASS PR synthetic flash fugacity and mass residual
PASS Minimum curvature vertical segment
PASS Reject invalid root, pressure, and saturation
PASS Default model: pvt
PASS Default model: ipr
PASS Default model: nodal
PASS Default model: vlp
PASS Default model: decline
PASS Default model: mbe
PASS Default model: volumetrics
PASS Default model: archie
PASS Default model: pseudopressure
PASS Default model: flash
PASS Default model: horizontal
PASS Default model: trajectory

33 passed, 0 failed

```
