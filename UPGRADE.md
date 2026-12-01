# Upgrades

## 2.1 to 2.2

* PHP 8.3 is the minimum supported version.
* `symfony/framework-bundle` and `symfony/yaml` must satisfy `^5.4|^6.4|^7.4|^8.1`. Symfony 8.1 and 8.2 require PHP 8.4.1 or later.
* If your project uses an older PHP or Symfony version, Composer can select a compatible 2.1 release when your package constraints allow it.

## 1.x to 2.0
* All exception classes has been removed.
* `SerializableTransformer` has been renamed to `JsonSerializableTransformer` and now can accept any Exception that implements `\JsonSerializable`.
* PHP 7.4 is now a requirement.
* Namespace changed from `Pccomponentes\Apixception` to `PcComponentes\Apixception`.
