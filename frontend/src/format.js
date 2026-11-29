export const DISTRICTS = [
  'Ampara', 'Anuradhapura', 'Badulla', 'Batticaloa', 'Colombo',
  'Galle', 'Gampaha', 'Hambantota', 'Jaffna', 'Kalutara',
  'Kandy', 'Kegalle', 'Kilinochchi', 'Kurunegala', 'Mannar',
  'Matale', 'Matara', 'Monaragala', 'Mullaitivu', 'Nuwara Eliya',
  'Polonnaruwa', 'Puttalam', 'Ratnapura', 'Trincomalee', 'Vavuniya',
];

// Cash on delivery fee charged by the backend (app/Support/DeliveryCharge.php).
export const deliveryFee = (firstOrder) => (firstOrder ? 200 : 400);

export const lkr = (n) => `LKR ${Number(n || 0).toLocaleString('en-LK')}`;

// "077 123 4567", "94771234567", "+94 77 123 4567" -> "+94771234567"; returns input unchanged if not a mobile number.
export function normalisePhone(input) {
  const digits = String(input).replace(/\D/g, '');
  const local = digits.startsWith('94') ? digits.slice(2) : digits.startsWith('0') ? digits.slice(1) : digits;
  return /^7\d{8}$/.test(local) ? `+94${local}` : String(input).trim();
}
