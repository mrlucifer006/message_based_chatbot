from neonize.events import MessageEv
from neonize.proto.Neonize_pb2 import MessageInfo

print("MessageEv fields:")
for field in MessageEv.DESCRIPTOR.fields:
    print(f"- {field.name}")

print("\nMessageInfo fields (if importable):")
try:
    # Try to find Info field type
    info_field = MessageEv.DESCRIPTOR.fields_by_name.get('Info')
    if info_field:
        print(f"Info type: {info_field.message_type.name}")
        for f in info_field.message_type.fields:
            print(f"  - {f.name}")
            if f.name == 'MessageSource':
                print(f"    MessageSource type: {f.message_type.name}")
                for ms_f in f.message_type.fields:
                    print(f"      - {ms_f.name}")
except Exception as e:
    print(f"Error: {e}")
