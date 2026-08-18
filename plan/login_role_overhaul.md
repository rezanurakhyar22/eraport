1. **Revamp login interface**
   - Update `resources/views/login.blade.php` to match the provided mock.
   - Include role tabs and ensure the form posts the selected role plus credentials.
   - Add supporting styles to `public/css/app-ui.css`.

2. **Role-aware authentication**
   - Add role metadata (new admin table + flags in `tb_walas` / `siswa`).
   - Build an auth flow (controller/service) that authenticates per role and stores role info in session.

3. **Route guards & permissions**
   - Introduce middleware to protect routes by role.
   - Update controllers/routes so admin has full CRUD, guru limited to allowed modules, siswa read-only.

4. **Navigation/dashboard updates**
   - Render menus and dashboard sections conditionally based on role.
   - Ensure siswa view is read-only with raport download links.

5. **Testing**
   - Seed sample accounts and test each login path and restricted route.

