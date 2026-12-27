"""
ACADEMIC DIGITAL SIGNATURE SYSTEM
Algoritma: RSA-PSS + SHA-256
Instalasi: pip install cryptography
Jalankan: python main.py
"""
from pathlib import Path
import hashlib
import secrets
from cryptography.hazmat.primitives.asymmetric import rsa, padding
from cryptography.hazmat.primitives import hashes, serialization
from cryptography.exceptions import InvalidSignature

BASE = Path(__file__).resolve().parent

def path(name):
    return BASE / name

def read_bytes(filename):
    return path(filename).read_bytes()

def generate_key_pair(private_name, public_name):
    private_key = rsa.generate_private_key(public_exponent=65537, key_size=2048)
    path(private_name).write_bytes(private_key.private_bytes(
        encoding=serialization.Encoding.PEM,
        format=serialization.PrivateFormat.PKCS8,
        encryption_algorithm=serialization.NoEncryption()))
    path(public_name).write_bytes(private_key.public_key().public_bytes(
        encoding=serialization.Encoding.PEM,
        format=serialization.PublicFormat.SubjectPublicKeyInfo))
    print(f"Berhasil membuat {private_name} dan {public_name}.")

def load_private(filename):
    return serialization.load_pem_private_key(read_bytes(filename), password=None)

def load_public(filename):
    return serialization.load_pem_public_key(read_bytes(filename))

def calculate_hash(filename):
    digest = hashlib.sha256(read_bytes(filename)).hexdigest()
    print("SHA-256:", digest)
    return digest

def sign_document(document_name, private_name, signature_name):
    private_key = load_private(private_name)
    document = read_bytes(document_name)
    signature = private_key.sign(
        document,
        padding.PSS(mgf=padding.MGF1(hashes.SHA256()),
                    salt_length=padding.PSS.MAX_LENGTH),
        hashes.SHA256())
    path(signature_name).write_bytes(signature)
    print(f"Signature berhasil dibuat: {signature_name}")

def verify_document(document_name, signature_name, public_name):
    try:
        public_key = load_public(public_name)
        public_key.verify(
            read_bytes(signature_name),
            read_bytes(document_name),
            padding.PSS(mgf=padding.MGF1(hashes.SHA256()),
                        salt_length=padding.PSS.MAX_LENGTH),
            hashes.SHA256())
        return "VALID"
    except (InvalidSignature, ValueError, TypeError, OSError) as exc:
        return "INVALID"

def ask_file(prompt):
    return input(prompt).strip()

def security_test(title, mode):
    print("=" * 40)
    print(title)
    doc = ask_file("Enter Document File : ")
    sig = ask_file("Enter Signature File : ")
    pub = ask_file("Enter Public Key File: ")
    expected = ask_file("Expected Result [VALID/INVALID]: ").upper()
    print("-" * 40)
    print("Algorithm        : RSA-PSS")
    print("Hash Function    : SHA-256")
    actual = verify_document(doc, sig, pub)
    print("Expected Result  :", expected)
    print("Actual Result    :", actual)
    print("Test Result      :", "PASS" if expected == actual else "FAIL")
    input("\nTekan Enter untuk kembali ke menu...")

def non_repudiation_test():
    print("=" * 40)
    print("NON-REPUDIATION TESTING")
    signer = ask_file("Enter Signer Name : ")
    receiver = ask_file("Enter Receiver Name: ")
    auditor = ask_file("Enter Auditor Name : ")
    doc = ask_file("Enter Document File : ")
    sig = ask_file("Enter Signature File : ")
    pub = ask_file("Enter Public Key File: ")
    denial = ask_file("Signer Denial [Y/N] : ").upper()