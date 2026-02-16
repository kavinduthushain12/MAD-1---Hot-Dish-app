<?php
// Since this is a stateless API (JWT or simple ID based), logout is handled client-side by clearing token.
// But we can return success message.
echo json_encode(["success" => true, "message" => "Logged out successfully"]);
?>
