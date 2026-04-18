<?php

namespace App;

use Closure;
use ReflectionClass;
use ReflectionMethod;
use ReflectionParameter;

class Container
{
    protected static Container $instance;
    protected array $instances = [];

    /*
    metodo responsavel por definir uma nova instancia, que vai conter o namespace da classe como
    chave e um metodo responsavel por fazer a construcao dela como valor
    */
    public function set(string $index, Closure $closure): void
    {
        $this->instances[$index] = $closure;
    }

    /*
    metodo responsavel por pegar uma instancia de alguma classe ou construi-la, caso seja
    necessario
    */
    public function get(string $index, array $params = []): object
    {
        if (!$this->has($index)) {
            $this->buildClassInContainer($index, $params);
        }

        return $this->instances[$index]($this);
    }

    public function has(string $index): bool
    {
        return isset($this->instances[$index]);
    }

    public static function singleton(): self
    {
        if (!isset(self::$instance)) {
            self::$instance = new self();
        }

        return self::$instance;
    }

    /*
    metodo responsavel por construir uma instancia de uma classe, ele conseguie fazer essa construcao 
    com classes que nao possuem construtor e tambem com classes que possuem, e se o construtor da
    classe em questao espera receber alguma outra instancia de alguma outra classe ela e providenciada tambem,
    e se essa outra instancia tambem esperar uma instancia ela tambem e providenciada, e esse processo
    se repete quantas vezes forem necessarias ate todas as instancias necessarias serem providenciadas
    */ 
    protected function buildClassInContainer(string $class, array $params = []): void
    {
        $reflection = new ReflectionClass($class);
        $constructor = $reflection->getConstructor();

        if (!$constructor) {
            $this->set($class, fn() => new $class());
            return;
        }

        $dependencies = $constructor->getParameters();
        $threatedDependencies = [];

        if (count($dependencies)) {
            $paramIndex = 0;
            $paramsKeys = array_keys($params);

            $threatedDependencies = array_map(function (ReflectionParameter $dependency) use ($params, $paramIndex, $paramsKeys) {
                $dependencyClass = $dependency->getType()->getName();

                /*
                abaixo e feita a instancia de parametros que esperam receber alguma instancia de
                alguma classe
                */  
                if (class_exists($dependencyClass.'.php')) {
                    if (!$this->has($dependencyClass)) {
                        $this->buildClassInContainer($dependencyClass);
                    }
    
                    return $this->get($dependencyClass);
                }

                $actualIndex = $paramIndex;
                $paramIndex++;

                if (count($params)) {
                    return $params[$paramsKeys[$actualIndex]];
                }
            }, $dependencies);
        }
        
        $this->set($class, fn() => $reflection->newInstanceArgs($threatedDependencies));
    }

    public function buildAndCallClassMethod(string $class, string $method, array $urlParams = []): void
    {
        $reflection = new ReflectionMethod($class, $method);
        $methodParams = $reflection->getParameters();

        $threatedParams = [];

        if (count($methodParams)) {
            $threatedParams = $this->threatParams($urlParams, $methodParams);
        }

        //abaixo os parametros de URL sao ordenados de acordo com a ordem que aparecem no metodo
        $reorderedURLParams = [];

        foreach ($methodParams as $methodParam) {
            if (isset($urlParams[$methodParam->name])) {
                $reorderedURLParams[$methodParam->name] = $urlParams[$methodParam->name];
            }
        }

        /*
        abaixo os parametros reordenados que possuem o nome de alguma classe instanciada sao removidos, isso e
        necessario pra que depois possamos selecionar atraves do nome do parametro apenas aqueles que nao
        esperam instancia de alguma classe, ou seja, aqueles que esperam alguma string, bool, int, etc...
        */
        foreach ($threatedParams as $threatedParam) {
            if (isset($threatedParam['class_name']) && isset($reorderedURLParams[$threatedParam['class_name']])) {
                unset($reorderedURLParams[$threatedParam['class_name']]);
            }
        }

        $preparedParams = [];

        if (count($threatedParams)) {
            foreach($threatedParams as $threatedParam) {
                //a verificacao abaixo retorna true caso o parametro seja uma classe instanciada
                if (isset($threatedParam['class_name'])) {
                    $preparedParams[] = $threatedParam['default_data'];
                } else {
                    //abaixo verificamos se o parametro tem algum valor padrao e se nao tem outro valor na URL que possa sobrescreve-lo
                    if (isset($threatedParam['default_data']) && !isset($reorderedURLParams[$threatedParam['param_name']])) {
                        $preparedParams[] = $threatedParam['default_data'];

                    //abaixo verificamos se existe algum valor na URL para o $threatedParam atual
                    } else if (isset($reorderedURLParams[$threatedParam['param_name']])) {
                        $preparedParams[] = $reorderedURLParams[$threatedParam['param_name']];
                    }
                }
            }
        }

        $classInstance = $this->get($class);
        call_user_func_array([$classInstance, $method], $preparedParams);
    }

    /*
    o metodo abaixo e responsavel por verificar os parametros da rota no $urlParams e os parametros 
    que sao esperados no metodo do controller associado a essa rota no $methodParams, e tratamos eles 
    de acordo com seu tipo, e se o parametro esperado for instancia de alguma classe essa instancia 
    e feita abaixo tambem
    */
    private function threatParams(array $urlParams, array $methodParams): array
    {
        return array_map(function (ReflectionParameter $dependency) use ($urlParams) {
                $value = [];
                $value['param_name'] = $dependency->name;

                /*
                abaixo verificamos se um parametro possui algum tipo definido, o que e util para
                caso o parametro espere uma instancia de uma classe ou para casos em que so queremos
                evitar que alguem mande uma string para um parametro que espera um valor do tipo int 
                por exemplo
                */
                if ($dependency->hasType()) {
                    $gettypeTypes = ['int' => 'integer', 'bool' => 'boolean'];
                    $dependencyTypeName = '';

                    //o if abaixo serve para parametros que aceitam mais de um tipo
                    if (strpos($dependency->getType(), '|')) {
                        $dependencyTypeName = explode('|', $dependency->getType());

                        foreach ($dependencyTypeName as $key => $value) {
                            if (isset($gettypeTypes[$value])) {
                                $dependencyTypeName[$key] = $gettypeTypes[$value];
                            }
                        }
                    } else {
                        $dependencyTypeName =
                            $gettypeTypes[$dependency->getType()->getName()] ?? $dependency->getType()->getName();
                    }

                    $value['type'] = $dependencyTypeName;

                    /*
                    o if abaixo e executado em parametros que esperam uma instancia de alguma classe,
                    e atraves dele que conseguimos trabalhar com metodos de controllers que esperam
                    algum model ou service nos parametros, pois abaixo nos pegamos essa instancia
                    (ou construimos se for o caso) e depois providenciamos ele ao metodo no momento
                    da sua chamada
                    */  
                    if (!is_array($dependencyTypeName) && !in_array($dependencyTypeName, $gettypeTypes) && class_exists($dependencyTypeName)) {
                        $className = explode("\\", $dependencyTypeName);
                        $className = strtolower(end($className));

                        $paramsKeys = array_keys($urlParams);

                        $classParams = [];

                        /*
                        abaixo verificamos se tem algum parametro de url com o mesmo nome da classe que
                        vai ser instanciada no metodo, se sim, ele sera usado no construtor da
                        classe, isso sera util quando formos trabalhar com models por exemplo
                        */
                        if (in_array($className, $paramsKeys)) {
                            $classParams[$className] = $urlParams[$className];
                        }

                        $value['default_data'] = $this->get($dependencyTypeName, $classParams);
                        $value['class_name'] = $className;

                        return $value;
                    }

                    /*
                    para parametros opcionais que nao receberam nenhum valor pegamos o proprio valor
                    padrao dele e providenciamos abaixo
                    */
                    if ($dependency->isOptional()) {
                        $value['default_data'] = $dependency->getDefaultValue();

                        return $value;
                    }

                    $value['default_data'] = null;
                    return $value;
                }

                /*
                para parametros opcionais que nao receberam nenhum valor pegamos o proprio valor
                padrao dele e providenciamos abaixo
                */
                if ($dependency->isOptional()) {
                    $value['type'] = null;
                    $value['default_data'] = $dependency->getDefaultValue();

                    return $value;
                }
            }, $methodParams);
    }
}
